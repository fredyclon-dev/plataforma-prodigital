<?php

namespace Tests\Feature;

use App\Models\CatalogOrder;
use App\Models\CatalogProduct;
use App\Models\CatalogSetting;
use App\Models\Module;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_disallowed_payment_method_is_rejected(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        $product = TenantContext::runFor($colmado, fn () => CatalogProduct::where('sku', 'LAT-CAF-500')->firstOrFail());

        // Por defecto solo se permite efectivo -> bizum y un método inventado deben ser rechazados
        $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $product->getKey(), 'quantity' => 1]],
            'fulfilment' => CatalogOrder::FULFILMENT_PICKUP,
            'payment_method' => CatalogSetting::PAYMENT_BIZUM,
            'customer_name' => 'Cliente Bizum Rechazado',
            'customer_phone' => '661 700 101',
        ])->assertSessionHasErrors('payment_method');

        $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $product->getKey(), 'quantity' => 1]],
            'fulfilment' => CatalogOrder::FULFILMENT_PICKUP,
            'payment_method' => 'criptomoneda',
            'customer_name' => 'Cliente Inventado',
            'customer_phone' => '661 700 102',
        ])->assertSessionHasErrors('payment_method');
    }

    public function test_allowed_payment_method_is_saved_and_shown_in_catalog_confirmation_whatsapp_and_panel(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        $mateo = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();

        TenantContext::runFor($colmado, function (): void {
            CatalogSetting::updateOrCreate(
                ['module_key' => Module::KEY_LATINOS],
                [
                    'delivery_enabled' => true,
                    'delivery_slots' => ['Mañana (09:30 - 13:30)'],
                    'pickup_enabled' => true,
                    'pickup_label' => 'Recogida en tienda',
                    'payment_methods' => [
                        CatalogSetting::PAYMENT_EFECTIVO,
                        CatalogSetting::PAYMENT_BIZUM,
                        CatalogSetting::PAYMENT_TARJETA_ENTREGA,
                    ],
                ]
            );
        });

        // La página pública muestra el aviso obligatorio y las opciones configuradas
        $this->get('/l/colmado-latino-palma')
            ->assertOk()
            ->assertSee('Pagas al recibir el pedido o al recogerlo. No se cobra nada online.')
            ->assertSee('Bizum al entregar o recoger')
            ->assertSee('Tarjeta (datáfono en entrega o tienda)');

        $product = TenantContext::runFor($colmado, fn () => CatalogProduct::where('sku', 'LAT-CAF-500')->firstOrFail());

        $response = $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $product->getKey(), 'quantity' => 1]],
            'fulfilment' => CatalogOrder::FULFILMENT_DELIVERY,
            'delivery_zone' => 'Calle Industria 9',
            'delivery_slot' => 'Mañana (09:30 - 13:30)',
            'payment_method' => CatalogSetting::PAYMENT_BIZUM,
            'customer_name' => 'Laura Bizum',
            'customer_phone' => '661 700 202',
        ]);

        $response->assertRedirect();

        $order = TenantContext::runFor($colmado, fn () => CatalogOrder::where('delivery_zone', 'Calle Industria 9')->firstOrFail());
        $this->assertSame(CatalogSetting::PAYMENT_BIZUM, $order->payment_method);

        // Confirmación muestra aviso, forma de pago y enlace de WhatsApp con forma de pago
        $confirmation = $this->followRedirects($response);
        $confirmation->assertOk()
            ->assertSee('Pagas al recibir el pedido o al recogerlo. No se cobra nada online.')
            ->assertSee('Bizum al entregar o recoger')
            ->assertSee(rawurlencode('Forma de pago: Bizum al entregar o recoger'), false);

        // Panel del negocio muestra la forma de pago en el listado y en el detalle del pedido
        $this->actingAs($mateo)
            ->get('/app/colmado-latino-palma/catalog-orders')
            ->assertOk()
            ->assertSee('Bizum al entregar o recoger');

        $this->actingAs($mateo)
            ->get('/app/colmado-latino-palma/catalog-orders/'.$order->getKey().'/edit')
            ->assertOk()
            ->assertSee('Forma de pago al entregar');
    }
}
