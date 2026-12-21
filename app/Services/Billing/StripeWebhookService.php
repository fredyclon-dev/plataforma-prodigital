<?php

namespace App\Services\Billing;

use App\Models\Module;
use App\Models\StripeEvent;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Support\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookService
{
    /**
     * Verify Stripe webhook HMAC signature and return the parsed Stripe Event.
     *
     * @throws SignatureVerificationException
     * @throws UnexpectedValueException
     */
    public function verifySignature(string $payload, string $signatureHeader, ?string $secret = null): Event
    {
        $webhookSecret = $secret ?: (string) config('services.stripe.webhook_secret');

        if ($webhookSecret === '') {
            throw new UnexpectedValueException('STRIPE_WEBHOOK_SECRET no está configurado.');
        }

        return Webhook::constructEvent($payload, $signatureHeader, $webhookSecret);
    }

    /**
     * Build a valid Stripe-Signature header for local sandbox tests and automated verification.
     */
    public function signPayload(string $payload, ?string $secret = null, ?int $timestamp = null): string
    {
        $webhookSecret = $secret ?: (string) config('services.stripe.webhook_secret');
        $ts = $timestamp ?? time();
        $signedPayload = "{$ts}.{$payload}";
        $signature = hash_hmac('sha256', $signedPayload, $webhookSecret);

        return "t={$ts},v1={$signature}";
    }

    /**
     * Process a verified Stripe event idempotently and synchronize tenant & tenant_module state.
     *
     * @return array{handled: bool, duplicate?: bool, event: string, tenant_id: ?int, action: string}
     */
    public function handleEvent(Event $event): array
    {
        return TenantContext::withoutTenant(function () use ($event): array {
            $type = (string) $event->type;
            $eventId = is_string($event->id ?? null) ? trim($event->id) : '';
            $object = $event->data->object;

            return DB::transaction(function () use ($eventId, $type, $object): array {
                if ($eventId !== '') {
                    if (StripeEvent::where('event_id', $eventId)->exists()) {
                        return [
                            'handled' => true,
                            'duplicate' => true,
                            'event' => $type,
                            'tenant_id' => null,
                            'action' => 'already_processed',
                        ];
                    }

                    try {
                        StripeEvent::create([
                            'event_id' => $eventId,
                            'type' => $type,
                            'processed_at' => now(),
                        ]);
                    } catch (QueryException $e) {
                        if ((string) $e->getCode() === '23000') {
                            return [
                                'handled' => true,
                                'duplicate' => true,
                                'event' => $type,
                                'tenant_id' => null,
                                'action' => 'already_processed',
                            ];
                        }

                        throw $e;
                    }
                }

                return match ($type) {
                    'checkout.session.completed' => $this->activateFromObject($type, $object),
                    'invoice.paid' => $this->activateFromObject($type, $object),
                    'invoice.payment_failed' => $this->suspendFromObject($type, $object, 'past_due'),
                    'customer.subscription.deleted' => $this->suspendFromObject($type, $object, 'canceled'),
                    default => [
                        'handled' => false,
                        'event' => $type,
                        'tenant_id' => null,
                        'action' => 'ignored',
                    ],
                };
            });
        });
    }

    protected function activateFromObject(string $eventType, object $object): array
    {
        $tenant = $this->resolveTenant($object);

        if (! $tenant) {
            Log::warning('Stripe webhook recibido sin tenant resoluble.', ['event' => $eventType]);

            return [
                'handled' => false,
                'event' => $eventType,
                'tenant_id' => null,
                'action' => 'tenant_not_found',
            ];
        }

        $customerId = $object->customer ?? null;
        $updates = [
            'status' => Tenant::STATUS_ACTIVE,
            'subscription_status' => 'active',
        ];
        if (is_string($customerId) && $customerId !== '') {
            $updates['stripe_customer_id'] = $customerId;
        }
        $tenant->update($updates);

        $moduleKey = $this->extractMetadataValue($object, 'module_key');
        if ($moduleKey) {
            $module = Module::where('key', $moduleKey)->first();
            if ($module) {
                $tenant->activateModule($module);
            }
        } else {
            $tenant->tenantModules()->each(fn (TenantModule $tm) => $tm->activate());
        }

        return [
            'handled' => true,
            'event' => $eventType,
            'tenant_id' => (int) $tenant->getKey(),
            'action' => 'activated',
        ];
    }

    protected function suspendFromObject(string $eventType, object $object, string $subscriptionStatus): array
    {
        $tenant = $this->resolveTenant($object);

        if (! $tenant) {
            Log::warning('Stripe webhook de suspensión sin tenant resoluble.', ['event' => $eventType]);

            return [
                'handled' => false,
                'event' => $eventType,
                'tenant_id' => null,
                'action' => 'tenant_not_found',
            ];
        }

        $tenant->update([
            'subscription_status' => $subscriptionStatus,
        ]);

        $moduleKey = $this->extractMetadataValue($object, 'module_key');
        if ($moduleKey) {
            $module = Module::where('key', $moduleKey)->first();
            if ($module) {
                TenantModule::where('tenant_id', $tenant->getKey())
                    ->where('module_id', $module->getKey())
                    ->update(['status' => TenantModule::STATUS_SUSPENDED]);
            }
        } else {
            $tenant->suspendAllModules();
        }

        return [
            'handled' => true,
            'event' => $eventType,
            'tenant_id' => (int) $tenant->getKey(),
            'action' => 'suspended',
        ];
    }

    protected function resolveTenant(object $object): ?Tenant
    {
        $tenantId = $this->extractMetadataValue($object, 'tenant_id');
        if ($tenantId !== null && is_numeric($tenantId)) {
            $tenant = Tenant::find((int) $tenantId);
            if ($tenant) {
                return $tenant;
            }
        }

        $customerId = $object->customer ?? null;
        if (is_string($customerId) && $customerId !== '') {
            return Tenant::where('stripe_customer_id', $customerId)->first();
        }

        return null;
    }

    protected function extractMetadataValue(object $object, string $key): ?string
    {
        if (isset($object->metadata) && isset($object->metadata->{$key})) {
            return (string) $object->metadata->{$key};
        }

        if (isset($object->subscription_details->metadata->{$key})) {
            return (string) $object->subscription_details->metadata->{$key};
        }

        return null;
    }
}
