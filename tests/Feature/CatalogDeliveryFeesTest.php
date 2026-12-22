<?php

namespace Tests\Feature;

use App\Models\CatalogOrder;
use App\Models\CatalogProduct;
use App\Models\CatalogSetting;
use App\Models\Module;
use App\Models\Tenant;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogDeliveryFeesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();

        TenantContext::runFor($colmado, function (): void {
            CatalogSetting::updateOrCreate(
                ['module_key' => Module::KEY_LATINOS],
                [
                    'delivery_enabled' => true,
                    'delivery_slots' => ['Mañana (10:00 - 14:00)', 'Tarde (17:00 - 20:00)'],
                    'pickup_enabled' => true,
                    'pickup_label' => 'Recogida en tienda',
                    'delivery_fee' => 3.50,
                    'free_delivery_from' => 20.00,
                    'min_order_amount' => 10.00,
                    'payment_methods' => [CatalogSetting::PAYMENT_EFECTIVO],
                ]
            );
        });
    }

    public function test_pickup_order_has_zero_delivery_fee_no_minimum_and_no_address_required(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        // Harina Pan promo = 2.95 EUR (por debajo del mínimo de 10.00 EUR de reparto)
        $harina = TenantContext::runFor($colmado, fn () => CatalogProduct::where('sku', 'LAT-HPAN-1K')->firstOrFail());

        $response = $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $harina->getKey(), 'quantity' => 1]],
            'fulfilment' => CatalogOrder::FULFILMENT_PICKUP,
            'customer_name' => 'Lucía Recogida',
            'customer_phone' => '661 800 100',
        ]);

        $response->assertRedirect();

        $order = TenantContext::runFor($colmado, fn () => CatalogOrder::where('fulfilment', CatalogOrder::FULFILMENT_PICKUP)->latest('id')->firstOrFail());
        $this->assertSame('2.95', (string) $order->subtotal);
        $this->assertSame('0.00', (string) $order->delivery_fee);
        $this->assertSame('2.95', (string) $order->total);
        $this->assertNull($order->delivery_zone);
        $this->assertSame('Recogida en tienda', $order->delivery_slot);

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('Recogida en tienda')
            ->assertSee('Gratis')
            ->assertSee('2,95 €');
    }

    public function test_delivery_order_applies_fee_when_below_free_threshold_and_ignores_tampered_totals(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        // Café Colombiano = 8.90 EUR x 2 = 17.80 EUR (>= 10 min, < 20 free) => + 3.50 = 21.30 EUR
        $cafe = TenantContext::runFor($colmado, fn () => CatalogProduct::where('sku', 'LAT-CAF-500')->firstOrFail());

        $response = $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $cafe->getKey(), 'quantity' => 2]],
            'fulfilment' => CatalogOrder::FULFILMENT_DELIVERY,
            'delivery_zone' => 'Calle Mayor 15, 2ºB',
            'delivery_slot' => 'Mañana (10:00 - 14:00)',
            'customer_name' => 'Carlos Reparto',
            'customer_phone' => '661 800 200',
            'subtotal' => 1.00,
            'delivery_fee' => 0.00,
            'total' => 1.00,
        ]);

        $response->assertRedirect();

        $order = TenantContext::runFor($colmado, fn () => CatalogOrder::where('delivery_zone', 'Calle Mayor 15, 2ºB')->firstOrFail());
        $this->assertSame(CatalogOrder::FULFILMENT_DELIVERY, $order->fulfilment);
        $this->assertSame('17.80', (string) $order->subtotal);
        $this->assertSame('3.50', (string) $order->delivery_fee);
        $this->assertSame('21.30', (string) $order->total);

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('17,80 €')
            ->assertSee('3,50 €')
            ->assertSee('21,30 €');
    }

    public function test_delivery_order_gets_free_shipping_when_reaching_threshold(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        // Café 8.90 x 3 = 26.70 EUR (>= 20.00) => envío 0.00
        $cafe = TenantContext::runFor($colmado, fn () => CatalogProduct::where('sku', 'LAT-CAF-500')->firstOrFail());

        $response = $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $cafe->getKey(), 'quantity' => 3]],
            'fulfilment' => CatalogOrder::FULFILMENT_DELIVERY,
            'delivery_zone' => 'Avenida Central 8',
            'delivery_slot' => 'Tarde (17:00 - 20:00)',
            'customer_name' => 'Elena Gratis',
            'customer_phone' => '661 800 300',
        ]);

        $response->assertRedirect();

        $order = TenantContext::runFor($colmado, fn () => CatalogOrder::where('delivery_zone', 'Avenida Central 8')->firstOrFail());
        $this->assertSame('26.70', (string) $order->subtotal);
        $this->assertSame('0.00', (string) $order->delivery_fee);
        $this->assertSame('26.70', (string) $order->total);
    }

    public function test_delivery_order_below_minimum_is_rejected_with_missing_amount(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        // Harina Pan 2.95 x 2 = 5.90 EUR (faltan 4,10 € para llegar a 10,00 €)
        $harina = TenantContext::runFor($colmado, fn () => CatalogProduct::where('sku', 'LAT-HPAN-1K')->firstOrFail());

        $response = $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $harina->getKey(), 'quantity' => 2]],
            'fulfilment' => CatalogOrder::FULFILMENT_DELIVERY,
            'delivery_zone' => 'Calle Corta 4',
            'delivery_slot' => 'Mañana (10:00 - 14:00)',
            'customer_name' => 'Pedro Mínimo',
            'customer_phone' => '661 800 400',
        ]);

        $response->assertSessionHasErrors('items');
        $errorMessage = (string) session('errors')->first('items');
        $this->assertStringContainsString('10,00 €', $errorMessage);
        $this->assertStringContainsString('4,10 €', $errorMessage);
    }
}
