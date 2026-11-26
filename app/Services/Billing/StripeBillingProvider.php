<?php

namespace App\Services\Billing;

use App\Models\Module;
use App\Models\Tenant;
use Stripe\StripeClient;

class StripeBillingProvider implements BillingProviderInterface
{
    private StripeClient $stripe;

    public function __construct(string $secretKey)
    {
        $this->stripe = new StripeClient($secretKey);
    }

    public function createSubscriptionCheckout(
        Tenant $tenant,
        Module $module,
        string $successUrl,
        string $cancelUrl
    ): array {
        $customerId = $tenant->stripe_customer_id;

        if (! $customerId) {
            $customer = $this->stripe->customers->create([
                'name' => $tenant->name,
                'email' => $tenant->email,
                'phone' => $tenant->phone,
                'metadata' => [
                    'tenant_id' => (string) $tenant->getKey(),
                    'tenant_slug' => $tenant->slug,
                    'nif' => (string) ($tenant->nif ?? ''),
                ],
            ]);
            $customerId = $customer->id;
            $tenant->update(['stripe_customer_id' => $customerId]);
        }

        $unitAmountCents = (int) round(((float) $module->monthly_price) * 100);

        $session = $this->stripe->checkout->sessions->create([
            'mode' => 'subscription',
            'customer' => $customerId,
            'payment_method_types' => ['sepa_debit', 'card'],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'eur',
                    'unit_amount' => $unitAmountCents,
                    'recurring' => ['interval' => 'month'],
                    'product_data' => [
                        'name' => "ProDigital · {$module->name}",
                        'description' => "Suscripción mensual SaaS para {$tenant->name}",
                    ],
                ],
            ]],
            'metadata' => [
                'tenant_id' => (string) $tenant->getKey(),
                'module_key' => $module->key,
            ],
            'subscription_data' => [
                'metadata' => [
                    'tenant_id' => (string) $tenant->getKey(),
                    'module_key' => $module->key,
                ],
            ],
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ]);

        return [
            'session_id' => $session->id,
            'customer_id' => $customerId,
            'checkout_url' => (string) $session->url,
            'sandbox' => false,
        ];
    }

    public function isSandbox(): bool
    {
        return false;
    }
}
