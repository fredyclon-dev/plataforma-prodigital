<?php

namespace Tests\Feature;

use App\Models\CourtBooking;
use App\Models\Customer;
use App\Models\Module;
use App\Models\NailAppointment;
use App\Models\NailService;
use App\Models\NailSpecialist;
use App\Models\RestaurantCategory;
use App\Models\RestaurantDish;
use App\Models\RestaurantReservation;
use App\Models\SportsCourt;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Wave1ModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_nails_module_strict_tenant_isolation_and_idor_protection(): void
    {
        $atelier = Tenant::where('slug', 'atelier-unas-palma')->firstOrFail();
        $claraUser = User::where('email', 'clara@atelierunas.test')->firstOrFail();

        $otherNailsTenant = Tenant::create([
            'name' => 'Estudio Uñas Inca',
            'slug' => 'estudio-unas-inca',
            'email' => 'inca@nails.test',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $otherNailsTenant->activateModule(Module::where('key', Module::KEY_NAILS)->firstOrFail());

        $otherService = TenantContext::runFor($otherNailsTenant, fn () => NailService::create([
            'name' => 'Manicura Secreta Inca',
            'category' => NailService::CATEGORY_MANICURA,
            'duration_minutes' => 45,
            'price' => 30.00,
        ]));

        // Policy & Global Scope block cross-tenant access
        TenantContext::runFor($atelier, function () use ($claraUser, $otherService): void {
            $this->assertFalse($claraUser->can('view', $otherService));
            $this->assertFalse($claraUser->can('update', $otherService));
            $this->assertSame(0, NailService::where('name', 'Manicura Secreta Inca')->count());
        });

        // Filament /app panel shows only own records and blocks cross-tenant edit IDOR (404)
        $this->actingAs($claraUser)
            ->get('/app/atelier-unas-palma/nail-services')
            ->assertOk()
            ->assertSee('Manicura Rusa Semipermanente')
            ->assertDontSee('Manicura Secreta Inca');

        $this->actingAs($claraUser)
            ->get('/app/atelier-unas-palma/nail-services/'.$otherService->getKey().'/edit')
            ->assertNotFound();

        $this->actingAs($claraUser)
            ->get('/app/estudio-unas-inca')
            ->assertNotFound();
    }

    public function test_public_nails_booking_flow_isolates_tenants_and_creates_appointment(): void
    {
        $atelier = Tenant::where('slug', 'atelier-unas-palma')->firstOrFail();

        $otherNailsTenant = Tenant::create([
            'name' => 'Estudio Uñas Inca',
            'slug' => 'estudio-unas-inca',
            'email' => 'inca@nails.test',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $otherNailsTenant->activateModule(Module::where('key', Module::KEY_NAILS)->firstOrFail());
        $otherSpecialist = TenantContext::runFor($otherNailsTenant, fn () => NailSpecialist::create([
            'name' => 'Especialista Secreta Inca',
        ]));

        $this->get('/n/atelier-unas-palma')
            ->assertOk()
            ->assertSee('Atelier Uñas Palma')
            ->assertSee('Manicura Rusa Semipermanente');

        $ownService = TenantContext::runFor($atelier, fn () => NailService::firstOrFail());
        $ownSpecialist = TenantContext::runFor($atelier, fn () => NailSpecialist::firstOrFail());

        $bookingDate = now()->addDays(5);
        if ($bookingDate->isSunday()) {
            $bookingDate->addDay();
        }

        // Cross-tenant specialist ID rejected
        $this->post('/n/atelier-unas-palma/reservar', [
            'service_id' => $ownService->getKey(),
            'specialist_id' => $otherSpecialist->getKey(),
            'date' => $bookingDate->format('Y-m-d'),
            'start_time' => '10:00',
            'customer_name' => 'Cliente Test',
            'customer_phone' => '699000111',
        ])->assertSessionHasErrors('service_id');

        // Valid nails booking
        $response = $this->post('/n/atelier-unas-palma/reservar', [
            'service_id' => $ownService->getKey(),
            'specialist_id' => $ownSpecialist->getKey(),
            'date' => $bookingDate->format('Y-m-d'),
            'start_time' => '10:00',
            'customer_name' => 'Laura Puig',
            'customer_phone' => '699000111',
        ]);

        $response->assertRedirect();
        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('Cita confirmada')
            ->assertSee('Añadir a Google Calendar')
            ->assertSee('calendar.google.com/calendar/render');
    }

    public function test_pistas_module_app_isolation_and_idor_protection(): void
    {
        $xiscoUser = User::where('email', 'xisco@pistasmarratxi.test')->firstOrFail();

        $otherClub = Tenant::create([
            'name' => 'Pádel Manacor',
            'slug' => 'padel-manacor',
            'email' => 'info@padelmanacor.test',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $otherClub->activateModule(Module::where('key', Module::KEY_PISTAS)->firstOrFail());

        $otherCourt = TenantContext::runFor($otherClub, fn () => SportsCourt::create([
            'name' => 'Pista Privada Manacor',
            'sport_type' => SportsCourt::SPORT_PADEL,
            'hourly_rate' => 28.00,
        ]));

        $this->actingAs($xiscoUser)
            ->get('/app/club-pistas-marratxi/sports-courts')
            ->assertOk()
            ->assertSee('Pista Pádel 1 Panorámica')
            ->assertDontSee('Pista Privada Manacor');

        $this->actingAs($xiscoUser)
            ->get('/app/club-pistas-marratxi/sports-courts/'.$otherCourt->getKey().'/edit')
            ->assertNotFound();
    }

    public function test_public_pistas_booking_flow_and_google_calendar_button(): void
    {
        $club = Tenant::where('slug', 'club-pistas-marratxi')->firstOrFail();

        $this->get('/p/club-pistas-marratxi')
            ->assertOk()
            ->assertSee('Club Pistas Marratxí')
            ->assertSee('Pista Pádel 1 Panorámica');

        $court = TenantContext::runFor($club, fn () => SportsCourt::firstOrFail());
        $bookingDate = now()->addDays(4)->format('Y-m-d');

        $response = $this->post('/p/club-pistas-marratxi/reservar', [
            'court_id' => $court->getKey(),
            'date' => $bookingDate,
            'start_time' => '11:00',
            'customer_name' => 'Carlos Pons',
            'customer_phone' => '688112233',
        ]);

        $response->assertRedirect();
        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('Pista confirmada')
            ->assertSee('Añadir a Google Calendar')
            ->assertSee('calendar.google.com/calendar/render');
    }

    public function test_restaurante_module_app_isolation_and_printable_qr_page(): void
    {
        $mariaUser = User::where('email', 'maria@bistrosantacatalina.test')->firstOrFail();

        $otherRest = Tenant::create([
            'name' => 'Restaurante Alcúdia',
            'slug' => 'restaurante-alcudia',
            'email' => 'hola@alcudia.test',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $otherRest->activateModule(Module::where('key', Module::KEY_RESTAURANTE)->firstOrFail());

        $otherDish = TenantContext::runFor($otherRest, function (): RestaurantDish {
            $cat = RestaurantCategory::create(['name' => 'Especiales Alcúdia']);

            return RestaurantDish::create([
                'category_id' => $cat->getKey(),
                'name' => 'Caldereta Secreta Alcúdia',
                'price' => 38.00,
            ]);
        });

        $this->actingAs($mariaUser)
            ->get('/app/bistro-santa-catalina/restaurant-dishes')
            ->assertOk()
            ->assertSee('Coca de Trampó Mallorquín')
            ->assertDontSee('Caldereta Secreta Alcúdia');

        $this->actingAs($mariaUser)
            ->get('/app/bistro-santa-catalina/restaurant-dishes/'.$otherDish->getKey().'/edit')
            ->assertNotFound();

        $this->actingAs($mariaUser)
            ->get('/app/bistro-santa-catalina/restaurant-menu-qr')
            ->assertOk()
            ->assertSee('Tarjeta QR para mesas')
            ->assertSee('<svg', false);
    }

    public function test_public_restaurante_menu_and_table_reservation_flow(): void
    {
        $this->get('/r/bistro-santa-catalina')
            ->assertOk()
            ->assertSee('Bistró Santa Catalina')
            ->assertSee('Coca de Trampó Mallorquín')
            ->assertSee('Arroz Seco de Gamba Roja');

        $bookingDate = now()->addDays(4)->format('Y-m-d');
        $response = $this->post('/r/bistro-santa-catalina/reservar', [
            'date' => $bookingDate,
            'time_slot' => '21:00',
            'party_size' => 4,
            'zone_preference' => RestaurantReservation::ZONE_TERRAZA,
            'customer_name' => 'Núria Sastre',
            'customer_phone' => '677223344',
        ]);

        $response->assertRedirect();
        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('Mesa confirmada')
            ->assertSee('Añadir a Google Calendar')
            ->assertSee('calendar.google.com/calendar/render');
    }

    public function test_suspended_nails_module_blocks_app_and_public_routes(): void
    {
        $atelier = Tenant::where('slug', 'atelier-unas-palma')->firstOrFail();
        $claraUser = User::where('email', 'clara@atelierunas.test')->firstOrFail();
        TenantModule::where('tenant_id', $atelier->getKey())->update(['status' => TenantModule::STATUS_SUSPENDED]);

        $this->actingAs($claraUser)
            ->get('/app/atelier-unas-palma/nail-services')
            ->assertForbidden();

        $this->get('/n/atelier-unas-palma')
            ->assertOk()
            ->assertSee('Agenda temporalmente inactiva');

        $this->post('/n/atelier-unas-palma/reservar', [])->assertForbidden();
    }

    public function test_suspended_pistas_module_blocks_app_and_public_routes(): void
    {
        $club = Tenant::where('slug', 'club-pistas-marratxi')->firstOrFail();
        $xiscoUser = User::where('email', 'xisco@pistasmarratxi.test')->firstOrFail();
        TenantModule::where('tenant_id', $club->getKey())->update(['status' => TenantModule::STATUS_SUSPENDED]);

        $this->actingAs($xiscoUser)
            ->get('/app/club-pistas-marratxi/sports-courts')
            ->assertForbidden();

        $this->get('/p/club-pistas-marratxi')
            ->assertOk()
            ->assertSee('Agenda temporalmente inactiva');

        $this->post('/p/club-pistas-marratxi/reservar', [])->assertForbidden();
    }

    public function test_suspended_restaurante_module_blocks_app_and_public_routes(): void
    {
        $bistro = Tenant::where('slug', 'bistro-santa-catalina')->firstOrFail();
        $mariaUser = User::where('email', 'maria@bistrosantacatalina.test')->firstOrFail();
        TenantModule::where('tenant_id', $bistro->getKey())->update(['status' => TenantModule::STATUS_SUSPENDED]);

        $this->actingAs($mariaUser)
            ->get('/app/bistro-santa-catalina/restaurant-dishes')
            ->assertForbidden();

        $this->actingAs($mariaUser)
            ->get('/app/bistro-santa-catalina/restaurant-menu-qr')
            ->assertForbidden();

        $this->get('/r/bistro-santa-catalina')
            ->assertOk()
            ->assertSee('Agenda temporalmente inactiva');

        $this->post('/r/bistro-santa-catalina/reservar', [])->assertForbidden();
    }

    public function test_unique_slot_constraint_prevents_double_booking_in_nails_and_pistas(): void
    {
        $atelier = Tenant::where('slug', 'atelier-unas-palma')->firstOrFail();
        $date = now()->addDays(6)->format('Y-m-d');

        // 1. nail_appointments unique constraint
        $nailFailed = false;
        try {
            TenantContext::runFor($atelier, function () use ($date): void {
                $specialist = NailSpecialist::firstOrFail();
                $service = NailService::firstOrFail();
                $customer = Customer::firstOrFail();

                NailAppointment::create([
                    'specialist_id' => $specialist->getKey(),
                    'service_id' => $service->getKey(),
                    'customer_id' => $customer->getKey(),
                    'date' => $date,
                    'start_time' => '12:00:00',
                    'end_time' => '13:00:00',
                    'status' => NailAppointment::STATUS_CONFIRMED,
                ]);

                NailAppointment::create([
                    'specialist_id' => $specialist->getKey(),
                    'service_id' => $service->getKey(),
                    'customer_id' => $customer->getKey(),
                    'date' => $date,
                    'start_time' => '12:00:00',
                    'end_time' => '13:00:00',
                    'status' => NailAppointment::STATUS_CONFIRMED,
                ]);
            });
        } catch (QueryException) {
            $nailFailed = true;
        }
        $this->assertTrue($nailFailed, 'nail_appointments debe impedir doble reserva en el mismo slot.');

        // 2. court_bookings unique constraint
        $club = Tenant::where('slug', 'club-pistas-marratxi')->firstOrFail();
        $courtFailed = false;
        try {
            TenantContext::runFor($club, function () use ($date): void {
                $court = SportsCourt::firstOrFail();
                $customer = Customer::firstOrFail();

                CourtBooking::create([
                    'court_id' => $court->getKey(),
                    'customer_id' => $customer->getKey(),
                    'date' => $date,
                    'start_time' => '19:00:00',
                    'end_time' => '20:00:00',
                    'total_price' => $court->hourly_rate,
                    'status' => CourtBooking::STATUS_CONFIRMED,
                ]);

                CourtBooking::create([
                    'court_id' => $court->getKey(),
                    'customer_id' => $customer->getKey(),
                    'date' => $date,
                    'start_time' => '19:00:00',
                    'end_time' => '20:00:00',
                    'total_price' => $court->hourly_rate,
                    'status' => CourtBooking::STATUS_CONFIRMED,
                ]);
            });
        } catch (QueryException) {
            $courtFailed = true;
        }
        $this->assertTrue($courtFailed, 'court_bookings debe impedir doble reserva en el mismo slot.');
    }
}
