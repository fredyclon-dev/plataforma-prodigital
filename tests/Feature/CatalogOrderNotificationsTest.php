<?php

namespace Tests\Feature;

use App\Filament\App\Resources\CatalogOrderResource;
use App\Mail\NewCatalogOrderMail;
use App\Models\CatalogOrder;
use App\Models\CatalogProduct;
use App\Models\Customer;
use App\Models\Module;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class CatalogOrderNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_new_order_notifies_only_owning_tenant_users_and_sends_email(): void
    {
        Mail::fake();

        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        $mateo = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();
        $rafa = User::where('email', 'rafa@distbaleares.test')->firstOrFail();

        $product = TenantContext::runFor($colmado, fn () => CatalogProduct::where('sku', 'LAT-CAF-500')->firstOrFail());

        $response = $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $product->getKey(), 'quantity' => 2]],
            'fulfilment' => CatalogOrder::FULFILMENT_DELIVERY,
            'delivery_zone' => 'Calle Nueva 21',
            'delivery_slot' => 'Mañana (09:30 - 13:30)',
            'customer_name' => 'Sofía Notificada',
            'customer_phone' => '661 900 101',
        ]);

        $response->assertRedirect();

        $order = TenantContext::runFor($colmado, fn () => CatalogOrder::where('delivery_zone', 'Calle Nueva 21')->firstOrFail());

        // Notificación en BD solo para los usuarios del negocio A (Mateo) y NUNCA para el negocio B (Rafa)
        $this->assertSame(1, $mateo->notifications()->count());
        $this->assertSame(0, $rafa->notifications()->count());

        $notification = $mateo->notifications()->firstOrFail();
        $payload = json_encode($notification->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->assertStringContainsString($order->order_code, (string) $payload);
        $this->assertStringContainsString('17,80', (string) $payload);
        $this->assertStringContainsString('Reparto a domicilio', (string) $payload);
        $this->assertStringContainsString('/app/colmado-latino-palma/catalog-orders/'.$order->getKey().'/edit', (string) $payload);

        // Correo enviado al email del negocio
        Mail::assertSent(NewCatalogOrderMail::class, function (NewCatalogOrderMail $mail) use ($colmado, $order): bool {
            return $mail->hasTo($colmado->email)
                && $mail->order->is($order);
        });
    }

    public function test_navigation_badge_counts_only_pending_orders_for_active_tenant(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        $dist = Tenant::where('slug', 'distribuciones-baleares')->firstOrFail();

        // Sembrar 2 pedidos pendientes en Colmado y 1 pendiente en Distribuidora
        TenantContext::runFor($colmado, function (): void {
            $customer = Customer::firstOrFail();
            CatalogOrder::create([
                'module_key' => Module::KEY_LATINOS,
                'customer_id' => $customer->getKey(),
                'fulfilment' => CatalogOrder::FULFILMENT_DELIVERY,
                'delivery_zone' => 'Zona A',
                'delivery_slot' => 'Mañana (09:30 - 13:30)',
                'subtotal' => 10.00,
                'delivery_fee' => 0.00,
                'total' => 10.00,
                'status' => CatalogOrder::STATUS_PENDING,
            ]);
            CatalogOrder::create([
                'module_key' => Module::KEY_LATINOS,
                'customer_id' => $customer->getKey(),
                'fulfilment' => CatalogOrder::FULFILMENT_PICKUP,
                'delivery_zone' => null,
                'delivery_slot' => 'Recogida en tienda',
                'subtotal' => 15.00,
                'delivery_fee' => 0.00,
                'total' => 15.00,
                'status' => CatalogOrder::STATUS_PENDING,
            ]);
        });

        TenantContext::runFor($dist, function (): void {
            $customer = Customer::firstOrFail();
            CatalogOrder::create([
                'module_key' => Module::KEY_DISTRIBUIDORA,
                'customer_id' => $customer->getKey(),
                'fulfilment' => CatalogOrder::FULFILMENT_DELIVERY,
                'delivery_zone' => 'Zona B',
                'delivery_slot' => 'Reparto 24h · Mañana (08:30 - 13:30)',
                'subtotal' => 50.00,
                'delivery_fee' => 0.00,
                'total' => 50.00,
                'status' => CatalogOrder::STATUS_PENDING,
            ]);
        });

        $mateo = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();
        $rafa = User::where('email', 'rafa@distbaleares.test')->firstOrFail();

        Filament::setCurrentPanel(Filament::getPanel('app'));

        $this->actingAs($mateo);
        Filament::setTenant($colmado);
        TenantContext::runFor($colmado, function (): void {
            $this->assertSame('2', CatalogOrderResource::getNavigationBadge());
        });

        $this->actingAs($rafa);
        Filament::setTenant($dist);
        TenantContext::runFor($dist, function (): void {
            $this->assertSame('1', CatalogOrderResource::getNavigationBadge());
        });
    }

    public function test_order_is_still_created_when_email_sending_throws_exception(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        $product = TenantContext::runFor($colmado, fn () => CatalogProduct::where('sku', 'LAT-CAF-500')->firstOrFail());

        Mail::shouldReceive('to')
            ->once()
            ->with($colmado->email)
            ->andThrow(new RuntimeException('SMTP temporalmente caído'));

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => str_contains($message, 'correo') && ($context['tenant_id'] ?? null) === $colmado->getKey());

        $response = $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $product->getKey(), 'quantity' => 1]],
            'fulfilment' => CatalogOrder::FULFILMENT_PICKUP,
            'customer_name' => 'Cliente Sin Fallo',
            'customer_phone' => '661 900 202',
        ]);

        $response->assertRedirect();
        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('Pedido registrado');

        $exists = TenantContext::runFor($colmado, fn () => CatalogOrder::whereHas('customer', fn ($q) => $q->where('phone', '661 900 202'))->exists());
        $this->assertTrue($exists);
    }
}
