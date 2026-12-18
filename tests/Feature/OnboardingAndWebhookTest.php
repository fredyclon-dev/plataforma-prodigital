<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Module;
use App\Models\StripeEvent;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Services\Billing\StripeWebhookService;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingAndWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_full_onboarding_flow_with_yousign_sandbox_and_stripe_webhook(): void
    {
        $this->get('/registro')->assertOk()->assertSee('Alta de negocio');

        $registerResponse = $this->post('/registro', [
            'business_name' => 'Barbería Sóller',
            'nif' => 'B16507777',
            'phone' => '971 630 120',
            'brand_color' => '#1B4332',
            'module_key' => Module::KEY_BARBERIA,
            'owner_name' => 'Pere Obrador',
            'email' => 'pere@soller.test',
            'password' => 'Soller2026!',
            'password_confirmation' => 'Soller2026!',
        ]);

        $tenant = Tenant::where('slug', 'barberia-soller')->firstOrFail();
        $this->assertSame(Tenant::STATUS_PENDING, $tenant->status);
        $this->assertFalse($tenant->hasActiveModule(Module::KEY_BARBERIA));

        $registerResponse->assertRedirect('/registro/barberia-soller/contrato');

        // Contract exists in sent status
        $contract = TenantContext::runFor($tenant, fn () => Contract::firstOrFail());
        $this->assertSame(Contract::STATUS_SENT, $contract->status);

        // Sign contract in sandbox mode
        $signResponse = $this->post('/registro/barberia-soller/contrato/firmar', [
            'accept_terms' => '1',
        ]);
        $signResponse->assertRedirect('/registro/barberia-soller/pago');

        $contract->refresh();
        $this->assertSame(Contract::STATUS_SIGNED, $contract->status);
        $this->assertNotNull($contract->signed_at);

        // Create checkout session in sandbox mode
        $checkoutResponse = $this->post('/registro/barberia-soller/pago/checkout');
        $checkoutResponse->assertRedirect();
        $this->assertStringContainsString('/registro/barberia-soller/pago/sandbox', (string) $checkoutResponse->headers->get('Location'));

        // Simulate signed Stripe webhook checkout.session.completed via /api/webhooks/stripe
        $webhookService = app(StripeWebhookService::class);
        $payload = json_encode([
            'id' => 'evt_test_checkout_001',
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_001',
                    'object' => 'checkout.session',
                    'customer' => 'cus_soller_001',
                    'metadata' => [
                        'tenant_id' => (string) $tenant->getKey(),
                        'module_key' => Module::KEY_BARBERIA,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $signature = $webhookService->signPayload($payload);

        $webhookResponse = $this->call(
            'POST',
            '/api/webhooks/stripe',
            [],
            [],
            [],
            [
                'HTTP_STRIPE_SIGNATURE' => $signature,
                'CONTENT_TYPE' => 'application/json',
            ],
            $payload
        );

        $webhookResponse->assertOk()->assertJsonPath('result.action', 'activated');

        $tenant->refresh();
        $this->assertSame(Tenant::STATUS_ACTIVE, $tenant->status);
        $this->assertSame('cus_soller_001', $tenant->stripe_customer_id);
        $this->assertTrue($tenant->hasActiveModule(Module::KEY_BARBERIA));

        // Simulate invoice.payment_failed -> must automatically suspend tenant_module
        $failedPayload = json_encode([
            'id' => 'evt_test_failed_001',
            'object' => 'event',
            'type' => 'invoice.payment_failed',
            'data' => [
                'object' => [
                    'id' => 'in_test_001',
                    'object' => 'invoice',
                    'customer' => 'cus_soller_001',
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $failedSignature = $webhookService->signPayload($failedPayload);

        $this->call(
            'POST',
            '/api/webhooks/stripe',
            [],
            [],
            [],
            [
                'HTTP_STRIPE_SIGNATURE' => $failedSignature,
                'CONTENT_TYPE' => 'application/json',
            ],
            $failedPayload
        )->assertOk()->assertJsonPath('result.action', 'suspended');

        $tenant->refresh();
        $this->assertSame('past_due', $tenant->subscription_status);
        $this->assertFalse($tenant->hasActiveModule(Module::KEY_BARBERIA));
        $this->assertSame(
            TenantModule::STATUS_SUSPENDED,
            $tenant->tenantModules()->firstOrFail()->status
        );
    }

    public function test_stripe_webhook_rejects_invalid_or_missing_signature(): void
    {
        $payload = json_encode(['id' => 'evt_fake', 'type' => 'invoice.paid'], JSON_THROW_ON_ERROR);

        $this->call('POST', '/api/webhooks/stripe', [], [], [], ['CONTENT_TYPE' => 'application/json'], $payload)
            ->assertStatus(400);

        $this->call(
            'POST',
            '/api/webhooks/stripe',
            [],
            [],
            [],
            [
                'HTTP_STRIPE_SIGNATURE' => 't=12345,v1=invalid_signature',
                'CONTENT_TYPE' => 'application/json',
            ],
            $payload
        )->assertStatus(400);
    }

    public function test_stripe_webhook_ignores_duplicate_event_id_idempotently(): void
    {
        $tenant = Tenant::create([
            'name' => 'Barbería Idempotente',
            'slug' => 'barberia-idempotente',
            'email' => 'idempotente@ejemplo.test',
            'status' => Tenant::STATUS_PENDING,
        ]);

        $webhookService = app(StripeWebhookService::class);
        $payload = json_encode([
            'id' => 'evt_idempotent_dup_001',
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_dup_001',
                    'object' => 'checkout.session',
                    'customer' => 'cus_dup_001',
                    'metadata' => [
                        'tenant_id' => (string) $tenant->getKey(),
                        'module_key' => Module::KEY_BARBERIA,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $signature = $webhookService->signPayload($payload);

        // 1er envío: procesa y activa el negocio
        $this->call(
            'POST',
            '/api/webhooks/stripe',
            [],
            [],
            [],
            [
                'HTTP_STRIPE_SIGNATURE' => $signature,
                'CONTENT_TYPE' => 'application/json',
            ],
            $payload
        )->assertOk()->assertJsonPath('result.action', 'activated');

        $tenant->refresh();
        $this->assertSame(Tenant::STATUS_ACTIVE, $tenant->status);
        $this->assertTrue($tenant->hasActiveModule(Module::KEY_BARBERIA));
        $this->assertSame(1, StripeEvent::where('event_id', 'evt_idempotent_dup_001')->count());

        // Simulamos un cambio posterior de estado para confirmar que el reenvío no reprocesa el evento
        $tenant->suspendAllModules();
        $this->assertFalse($tenant->hasActiveModule(Module::KEY_BARBERIA));

        // 2º envío del mismo evento: no falla, no reprocesa y deja el mismo estado
        $this->call(
            'POST',
            '/api/webhooks/stripe',
            [],
            [],
            [],
            [
                'HTTP_STRIPE_SIGNATURE' => $signature,
                'CONTENT_TYPE' => 'application/json',
            ],
            $payload
        )
            ->assertOk()
            ->assertJsonPath('result.action', 'already_processed')
            ->assertJsonPath('result.duplicate', true);

        $this->assertFalse($tenant->fresh()->hasActiveModule(Module::KEY_BARBERIA));
        $this->assertSame(1, StripeEvent::where('event_id', 'evt_idempotent_dup_001')->count());
    }
}
