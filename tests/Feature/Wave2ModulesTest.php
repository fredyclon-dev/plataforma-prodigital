<?php

namespace Tests\Feature;

use App\Models\CatalogOrder;
use App\Models\CatalogProduct;
use App\Models\Customer;
use App\Models\Module;
use App\Models\QuoteRequest;
use App\Models\ServicePackage;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Wave2ModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_catalog_orders_strict_tenant_isolation_and_idor_protection(): void
    {
        $mateoUser = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();
        $dist = Tenant::where('slug', 'distribuciones-baleares')->firstOrFail();
        $distOrder = TenantContext::runFor($dist, fn () => CatalogOrder::firstOrFail());

        // Mateo (Colmado Latino) sees only his own orders, NEVER Distribuciones Baleares orders
        $this->actingAs($mateoUser)
            ->get('/app/colmado-latino-palma/catalog-orders')
            ->assertOk()
            ->assertSee('PDL-PLM001')
            ->assertDontSee('PDD-MRX001');

        // IDOR attempt on another tenant's catalog order -> 404
        $this->actingAs($mateoUser)
            ->get('/app/colmado-latino-palma/catalog-orders/'.$distOrder->getKey().'/edit')
            ->assertNotFound();

        // Cross-tenant panel route -> 404
        $this->actingAs($mateoUser)
            ->get('/app/distribuciones-baleares')
            ->assertNotFound();
    }

    public function test_quote_requests_strict_tenant_isolation_and_idor_protection(): void
    {
        $toniUser = User::where('email', 'toni@reformasserra.test')->firstOrFail();
        $limpieza = Tenant::where('slug', 'brisa-limpieza-balear')->firstOrFail();
        $limpiezaQuote = TenantContext::runFor($limpieza, fn () => QuoteRequest::firstOrFail());

        // Toni (Reformas Serra) sees only his own quotes, NEVER Brisa Limpieza quotes
        $this->actingAs($toniUser)
            ->get('/app/reformas-serra-mallorca/quote-requests')
            ->assertOk()
            ->assertSee('PDRF-PLM001')
            ->assertDontSee('PDLM-SLR001');

        // IDOR attempt on another tenant's quote request -> 404
        $this->actingAs($toniUser)
            ->get('/app/reformas-serra-mallorca/quote-requests/'.$limpiezaQuote->getKey().'/edit')
            ->assertNotFound();
    }

    public function test_public_latinos_and_distribuidora_catalog_order_flows(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        $dist = Tenant::where('slug', 'distribuciones-baleares')->firstOrFail();

        $latinoProduct = TenantContext::runFor($colmado, fn () => CatalogProduct::firstOrFail());
        $distProduct = TenantContext::runFor($dist, fn () => CatalogProduct::firstOrFail());

        // 1. /l/{slug} renders and rejects cross-tenant product ID
        $this->get('/l/colmado-latino-palma')
            ->assertOk()
            ->assertSee('Colmado Latino Palma')
            ->assertSee('Harina de Maíz Precocida Blanca');

        $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $distProduct->getKey(), 'quantity' => 1]],
            'customer_name' => 'Test Cross',
            'customer_phone' => '600111222',
            'delivery_zone' => 'Palma',
            'delivery_slot' => 'Mañana (09:30 - 13:30)',
        ])->assertSessionHasErrors('items');

        $latinoOrder = $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $latinoProduct->getKey(), 'quantity' => 2]],
            'customer_name' => 'Andrés Morales',
            'customer_phone' => '611999888',
            'delivery_zone' => 'Palma · Blanquerna',
            'delivery_slot' => 'Tarde (16:30 - 20:30)',
        ]);
        $latinoOrder->assertRedirect();
        $this->followRedirects($latinoOrder)
            ->assertOk()
            ->assertSee('Pedido registrado')
            ->assertSee('Confirmar pedido por WhatsApp')
            ->assertSee('https://wa.me/');

        // 2. /d/{slug} renders weekly offers & stock and creates B2B order
        $this->get('/d/distribuciones-baleares')
            ->assertOk()
            ->assertSee('Distribuciones Baleares 24h')
            ->assertSee('Ofertas de la semana')
            ->assertSee('Agua Mineral Vidrio 500ml');

        $distOrder = $this->post('/d/distribuciones-baleares/pedido', [
            'items' => [['product_id' => $distProduct->getKey(), 'quantity' => 3]],
            'customer_name' => 'Bar Central Palma',
            'customer_phone' => '622333444',
            'delivery_zone' => 'Palma · Olivar',
            'delivery_slot' => 'Reparto 24h · Mañana (08:30 - 13:30)',
        ]);
        $distOrder->assertRedirect();
        $this->followRedirects($distOrder)
            ->assertOk()
            ->assertSee('Pedido registrado')
            ->assertSee('https://wa.me/');
    }

    public function test_public_reformas_and_limpieza_quote_flows(): void
    {
        $reformas = Tenant::where('slug', 'reformas-serra-mallorca')->firstOrFail();
        $limpieza = Tenant::where('slug', 'brisa-limpieza-balear')->firstOrFail();

        $refPackage = TenantContext::runFor($reformas, fn () => ServicePackage::firstOrFail());
        $limPackage = TenantContext::runFor($limpieza, fn () => ServicePackage::firstOrFail());

        // 1. /ref/{slug} displays portfolio & creates quote request
        $this->get('/ref/reformas-serra-mallorca')
            ->assertOk()
            ->assertSee('Reformas Serra Mallorca')
            ->assertSee('Cocina Abierta y Microcemento en Santa Catalina');

        $refResponse = $this->post('/ref/reformas-serra-mallorca/presupuesto', [
            'package_id' => $refPackage->getKey(),
            'service_type' => $refPackage->name,
            'estimated_area_or_hours' => 18,
            'location_zone' => 'Palma · El Terreno',
            'customer_name' => 'Pere Joan',
            'customer_phone' => '655444333',
        ]);
        $refResponse->assertRedirect();
        $this->followRedirects($refResponse)
            ->assertOk()
            ->assertSee('Solicitud registrada')
            ->assertSee('Enviar solicitud por WhatsApp');

        // 2. /lim/{slug} displays calculator & creates quote request
        $this->get('/lim/brisa-limpieza-balear')
            ->assertOk()
            ->assertSee('Brisa Limpieza Balear')
            ->assertSee('Limpieza de Hogar por Horas');

        $limResponse = $this->post('/lim/brisa-limpieza-balear/presupuesto', [
            'package_id' => $limPackage->getKey(),
            'service_type' => $limPackage->name,
            'estimated_area_or_hours' => 4,
            'location_zone' => 'Sóller',
            'preferred_date' => now()->addDays(3)->format('Y-m-d'),
            'customer_name' => 'Aina Ripoll',
            'customer_phone' => '644555666',
        ]);
        $limResponse->assertRedirect();
        $this->followRedirects($limResponse)
            ->assertOk()
            ->assertSee('Solicitud registrada')
            ->assertSee('https://wa.me/');
    }

    public function test_suspended_latinos_module_blocks_app_and_public(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        $mateo = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();
        TenantModule::where('tenant_id', $colmado->getKey())->update(['status' => TenantModule::STATUS_SUSPENDED]);

        $this->actingAs($mateo)->get('/app/colmado-latino-palma/catalog-orders')->assertForbidden();
        $this->get('/l/colmado-latino-palma')->assertOk()->assertSee('Agenda temporalmente inactiva');
        $this->post('/l/colmado-latino-palma/pedido', [])->assertForbidden();
    }

    public function test_suspended_distribuidora_module_blocks_app_and_public(): void
    {
        $dist = Tenant::where('slug', 'distribuciones-baleares')->firstOrFail();
        $rafa = User::where('email', 'rafa@distbaleares.test')->firstOrFail();
        TenantModule::where('tenant_id', $dist->getKey())->update(['status' => TenantModule::STATUS_SUSPENDED]);

        $this->actingAs($rafa)->get('/app/distribuciones-baleares/catalog-products')->assertForbidden();
        $this->get('/d/distribuciones-baleares')->assertOk()->assertSee('Agenda temporalmente inactiva');
        $this->post('/d/distribuciones-baleares/pedido', [])->assertForbidden();
    }

    public function test_suspended_reformas_module_blocks_app_and_public(): void
    {
        $reformas = Tenant::where('slug', 'reformas-serra-mallorca')->firstOrFail();
        $toni = User::where('email', 'toni@reformasserra.test')->firstOrFail();
        TenantModule::where('tenant_id', $reformas->getKey())->update(['status' => TenantModule::STATUS_SUSPENDED]);

        $this->actingAs($toni)->get('/app/reformas-serra-mallorca/quote-requests')->assertForbidden();
        $this->get('/ref/reformas-serra-mallorca')->assertOk()->assertSee('Agenda temporalmente inactiva');
        $this->post('/ref/reformas-serra-mallorca/presupuesto', [])->assertForbidden();
    }

    public function test_suspended_limpieza_module_blocks_app_and_public(): void
    {
        $limpieza = Tenant::where('slug', 'brisa-limpieza-balear')->firstOrFail();
        $laura = User::where('email', 'laura@brisalimpieza.test')->firstOrFail();
        TenantModule::where('tenant_id', $limpieza->getKey())->update(['status' => TenantModule::STATUS_SUSPENDED]);

        $this->actingAs($laura)->get('/app/brisa-limpieza-balear/quote-requests')->assertForbidden();
        $this->get('/lim/brisa-limpieza-balear')->assertOk()->assertSee('Agenda temporalmente inactiva');
        $this->post('/lim/brisa-limpieza-balear/presupuesto', [])->assertForbidden();
    }
}
