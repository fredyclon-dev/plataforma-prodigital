<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\CashflowMovement;
use App\Models\CatalogOrder;
use App\Models\CourtBooking;
use App\Models\Module;
use App\Models\NailAppointment;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Services\Cashflow\CashflowService;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_cashflow_movements_strict_tenant_isolation_and_idor_protection(): void
    {
        $mateo = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();
        $dist = Tenant::where('slug', 'distribuciones-baleares')->firstOrFail();
        $distMovement = TenantContext::runFor($dist, fn () => CashflowMovement::firstOrFail());

        // Mateo sees only Colmado Latino cashflow, NEVER Distribuciones Baleares cashflow
        $this->actingAs($mateo)
            ->get('/app/colmado-latino-palma/cashflow-movements')
            ->assertOk()
            ->assertSee('Ventas mostrador y reparto Pere Garau')
            ->assertDontSee('Nave logística Polígono Son Castelló');

        // IDOR attempt on another tenant's movement -> 404
        $this->actingAs($mateo)
            ->get('/app/colmado-latino-palma/cashflow-movements/'.$distMovement->getKey().'/edit')
            ->assertNotFound();
    }

    public function test_csv_export_contains_utf8_bom_and_strictly_isolates_tenant_rows(): void
    {
        $mateo = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();

        // Authorized export for own tenant
        $response = $this->actingAs($mateo)
            ->get('/app/colmado-latino-palma/tesoreria/exportar-csv');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $csv = $response->getContent();
        // UTF-8 BOM check for Excel in Spain
        $this->assertTrue(str_starts_with($csv, "\xEF\xBB\xBF"), 'El CSV debe empezar con BOM UTF-8.');

        // Own tenant movements present
        $this->assertStringContainsString('Ventas mostrador y reparto Pere Garau', $csv);
        $this->assertStringContainsString('Importador alimentación latina', $csv);

        // Other tenants' movements MUST NEVER appear
        $this->assertStringNotContainsString('Nave logística Polígono Son Castelló', $csv);
        $this->assertStringNotContainsString('Certificación obra cocina Santa Catalina', $csv);
        $this->assertStringNotContainsString('Caja servicio sala y terraza', $csv);

        // Cross-tenant CSV export attempt -> 403 Forbidden
        $this->actingAs($mateo)
            ->get('/app/distribuciones-baleares/tesoreria/exportar-csv')
            ->assertForbidden();
    }

    public function test_suspended_tesoreria_module_blocks_panel_and_csv_export(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        $mateo = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();
        $tesoreriaModule = Module::where('key', Module::KEY_TESORERIA)->firstOrFail();

        TenantModule::where('tenant_id', $colmado->getKey())
            ->where('module_id', $tesoreriaModule->getKey())
            ->update(['status' => TenantModule::STATUS_SUSPENDED]);

        $this->actingAs($mateo)
            ->get('/app/colmado-latino-palma/cashflow-movements')
            ->assertForbidden();

        $this->actingAs($mateo)
            ->get('/app/colmado-latino-palma/tesoreria/exportar-csv')
            ->assertForbidden();
    }

    public function test_automatic_income_recording_is_idempotent_across_orders_and_bookings(): void
    {
        $cashflow = app(CashflowService::class);

        // 1. CatalogOrder idempotency
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        $order = TenantContext::runFor($colmado, fn () => CatalogOrder::firstOrFail());

        $first = $cashflow->recordFromCatalogOrder($order);
        $second = $cashflow->recordFromCatalogOrder($order);

        $this->assertNotNull($first);
        $this->assertNotNull($second);
        $this->assertSame($first->getKey(), $second->getKey());

        $countOrders = TenantContext::runFor($colmado, fn () => CashflowMovement::where('source_type', 'catalog_order')
            ->where('source_id', $order->getKey())
            ->count());
        $this->assertSame(1, $countOrders);

        // 2. NailAppointment idempotency
        $atelier = Tenant::where('slug', 'atelier-unas-palma')->firstOrFail();
        $nailAppt = TenantContext::runFor($atelier, fn () => NailAppointment::firstOrFail());

        $n1 = $cashflow->recordFromNailAppointment($nailAppt);
        $n2 = $cashflow->recordFromNailAppointment($nailAppt);
        $this->assertSame($n1->getKey(), $n2->getKey());

        // 3. CourtBooking idempotency
        $club = Tenant::where('slug', 'club-pistas-marratxi')->firstOrFail();
        $courtBooking = TenantContext::runFor($club, fn () => CourtBooking::firstOrFail());

        $c1 = $cashflow->recordFromCourtBooking($courtBooking);
        $c2 = $cashflow->recordFromCourtBooking($courtBooking);
        $this->assertSame($c1->getKey(), $c2->getKey());

        // 4. Barber Appointment (when tesoreria is inactive on Tramuntana -> returns null cleanly; when active -> idempotent)
        $tramuntana = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();
        $barberAppt = TenantContext::runFor($tramuntana, fn () => Appointment::firstOrFail());

        $this->assertNull($cashflow->recordFromBarberAppointment($barberAppt));

        $tramuntana->activateModule(Module::where('key', Module::KEY_TESORERIA)->firstOrFail());
        $b1 = $cashflow->recordFromBarberAppointment($barberAppt);
        $b2 = $cashflow->recordFromBarberAppointment($barberAppt);
        $this->assertNotNull($b1);
        $this->assertSame($b1->getKey(), $b2->getKey());
    }
}
