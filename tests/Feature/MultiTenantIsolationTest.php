<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberService;
use App\Models\Customer;
use App\Models\Module;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class MultiTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_global_scope_fails_closed_when_no_tenant_context_is_active(): void
    {
        TenantContext::clear();

        $this->assertSame(0, Barber::count());
        $this->assertSame(0, BarberService::count());
        $this->assertSame(0, Customer::count());
        $this->assertSame(0, Appointment::count());
    }

    public function test_global_scope_strictly_isolates_records_between_two_mallorca_barberias(): void
    {
        $tramuntana = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();
        $catalina = Tenant::where('slug', 'salon-santa-catalina')->firstOrFail();

        $tramuntanaBarbers = TenantContext::runFor($tramuntana, fn () => Barber::pluck('name')->all());
        $catalinaBarbers = TenantContext::runFor($catalina, fn () => Barber::pluck('name')->all());

        $this->assertContains('Marc Soler', $tramuntanaBarbers);
        $this->assertNotContains('Pau Nadal', $tramuntanaBarbers);

        $this->assertContains('Pau Nadal', $catalinaBarbers);
        $this->assertNotContains('Marc Soler', $catalinaBarbers);
    }

    public function test_creating_model_without_tenant_throws_exception(): void
    {
        TenantContext::clear();

        $this->expectException(RuntimeException::class);

        Barber::create([
            'name' => 'Barbero Sin Tenant',
            'specialty' => 'Test',
        ]);
    }

    public function test_policy_blocks_cross_tenant_record_access_and_suspended_module(): void
    {
        $tramuntana = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();
        $catalina = Tenant::where('slug', 'salon-santa-catalina')->firstOrFail();
        $marcUser = User::where('email', 'marc@tramuntana.test')->firstOrFail();

        $tramuntanaService = TenantContext::runFor($tramuntana, fn () => BarberService::firstOrFail());
        $catalinaService = TenantContext::runFor($catalina, fn () => BarberService::firstOrFail());

        TenantContext::runFor($tramuntana, function () use ($marcUser, $tramuntanaService, $catalinaService): void {
            $this->assertTrue($marcUser->can('view', $tramuntanaService));
            $this->assertFalse($marcUser->can('view', $catalinaService));
            $this->assertFalse($marcUser->can('update', $catalinaService));
            $this->assertFalse($marcUser->can('delete', $catalinaService));
        });

        // Suspend barberia module for Tramuntana -> policies must immediately revoke access
        $barberiaModule = Module::where('key', Module::KEY_BARBERIA)->firstOrFail();
        TenantModule::where('tenant_id', $tramuntana->getKey())
            ->where('module_id', $barberiaModule->getKey())
            ->update(['status' => TenantModule::STATUS_SUSPENDED]);

        TenantContext::runFor($tramuntana, function () use ($marcUser, $tramuntanaService): void {
            $this->assertFalse($marcUser->can('viewAny', BarberService::class));
            $this->assertFalse($marcUser->can('view', $tramuntanaService));
        });
    }

    public function test_unique_slot_constraint_prevents_double_booking(): void
    {
        $tramuntana = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();

        $this->expectException(QueryException::class);

        TenantContext::runFor($tramuntana, function (): void {
            $barber = Barber::firstOrFail();
            $service = BarberService::firstOrFail();
            $customer = Customer::firstOrFail();
            $date = now()->addDays(5)->format('Y-m-d');

            Appointment::create([
                'barber_id' => $barber->getKey(),
                'service_id' => $service->getKey(),
                'customer_id' => $customer->getKey(),
                'date' => $date,
                'start_time' => '12:00:00',
                'end_time' => '12:30:00',
                'status' => Appointment::STATUS_CONFIRMED,
            ]);

            // Duplicate exact slot for same tenant + barber + date + start_time MUST fail at DB level
            Appointment::create([
                'barber_id' => $barber->getKey(),
                'service_id' => $service->getKey(),
                'customer_id' => $customer->getKey(),
                'date' => $date,
                'start_time' => '12:00:00',
                'end_time' => '12:30:00',
                'status' => Appointment::STATUS_CONFIRMED,
            ]);
        });
    }

    public function test_public_booking_web_isolates_tenants_and_creates_confirmed_appointment(): void
    {
        $tramuntana = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();
        $catalina = Tenant::where('slug', 'salon-santa-catalina')->firstOrFail();

        $response = $this->get('/b/barberia-tramuntana');
        $response->assertOk();
        $response->assertSee('Barbería Tramuntana');
        $response->assertSee('Corte Clásico');
        $response->assertDontSee('Corte Editorial');

        $tramuntanaService = TenantContext::runFor($tramuntana, fn () => BarberService::firstOrFail());
        $catalinaBarber = TenantContext::runFor($catalina, fn () => Barber::firstOrFail());
        $tramuntanaBarber = TenantContext::runFor($tramuntana, fn () => Barber::firstOrFail());

        $bookingDate = now()->addDays(4);
        if ($bookingDate->isSunday()) {
            $bookingDate->addDay();
        }

        // Cross-tenant barber ID injection must be rejected
        $tampered = $this->post('/b/barberia-tramuntana/reservar', [
            'service_id' => $tramuntanaService->getKey(),
            'barber_id' => $catalinaBarber->getKey(),
            'date' => $bookingDate->format('Y-m-d'),
            'start_time' => '10:00',
            'customer_name' => 'Cliente Test',
            'customer_phone' => '699111222',
        ]);
        $tampered->assertSessionHasErrors('service_id');

        // Valid booking creates appointment and redirects to confirmation
        $valid = $this->post('/b/barberia-tramuntana/reservar', [
            'service_id' => $tramuntanaService->getKey(),
            'barber_id' => $tramuntanaBarber->getKey(),
            'date' => $bookingDate->format('Y-m-d'),
            'start_time' => '10:00',
            'customer_name' => 'Toni Martorell',
            'customer_phone' => '699111222',
            'customer_email' => 'toni@ejemplo.es',
        ]);

        $valid->assertRedirect();
        $this->followRedirects($valid)
            ->assertOk()
            ->assertSee('Reserva confirmada')
            ->assertSee('Toni Martorell');
    }

    public function test_admin_panel_is_restricted_to_superadmin(): void
    {
        $superAdmin = User::where('email', 'admin@prodigitalmallorca.com')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get('/admin/tenants')
            ->assertOk()
            ->assertSee('Barbería Tramuntana')
            ->assertSee('Salón Santa Catalina');
    }

    public function test_business_owner_cannot_access_admin_panel(): void
    {
        $marcUser = User::where('email', 'marc@tramuntana.test')->firstOrFail();

        $this->actingAs($marcUser)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_app_panel_enforces_tenant_and_module_isolation(): void
    {
        $marcUser = User::where('email', 'marc@tramuntana.test')->firstOrFail();
        $tramuntana = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();

        // Business owner can access their own /app tenant panel and barberia resources
        $this->actingAs($marcUser)
            ->get('/app/barberia-tramuntana')
            ->assertOk();

        $this->actingAs($marcUser)
            ->get('/app/barberia-tramuntana/barbers')
            ->assertOk()
            ->assertSee('Marc Soler')
            ->assertDontSee('Pau Nadal');

        // Business owner CANNOT access another business's /app tenant panel
        $this->actingAs($marcUser)
            ->get('/app/salon-santa-catalina')
            ->assertStatus(404);

        // When barberia module is suspended, /app/{slug}/barbers must return 403
        $barberiaModule = Module::where('key', Module::KEY_BARBERIA)->firstOrFail();
        TenantModule::where('tenant_id', $tramuntana->getKey())
            ->where('module_id', $barberiaModule->getKey())
            ->update(['status' => TenantModule::STATUS_SUSPENDED]);

        $this->actingAs($marcUser)
            ->get('/app/barberia-tramuntana/barbers')
            ->assertForbidden();
    }
}
