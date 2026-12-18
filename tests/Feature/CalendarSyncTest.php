<?php

namespace Tests\Feature;

use App\Filament\App\Widgets\CalendarSyncWidget;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberService;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CalendarSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_ics_feed_returns_valid_rfc5545_without_exposing_sensitive_personal_data(): void
    {
        $atelier = Tenant::where('slug', 'atelier-unas-palma')->firstOrFail();
        $token = $atelier->calendar_token;
        $this->assertNotEmpty($token);

        $response = $this->get("/calendar/{$atelier->slug}/{$token}.ics");

        $response->assertOk();
        $this->assertStringContainsString('text/calendar', (string) $response->headers->get('Content-Type'));

        $body = $response->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $body);
        $this->assertStringContainsString('BEGIN:VEVENT', $body);
        $this->assertStringContainsString('PDN-PLM001', $body);
        $this->assertStringContainsString('Marta', $body);

        // RGPD strict: must NEVER expose email, phone, surname, or sensitive notes
        $this->assertStringNotContainsString('marta.bonet@ejemplo.es', $body);
        $this->assertStringNotContainsString('633 110 401', $body);
        $this->assertStringNotContainsString('Bonet', $body);
        $this->assertStringNotContainsString('piel muy reactiva', $body);

        // Also check restaurante feed RGPD compliance
        $bistro = Tenant::where('slug', 'bistro-santa-catalina')->firstOrFail();
        $bistroFeed = $this->get("/calendar/{$bistro->slug}/{$bistro->calendar_token}.ics")
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('PDR-CAT001', $bistroFeed);
        $this->assertStringNotContainsString('elena.vidal@ejemplo.es', $bistroFeed);
        $this->assertStringNotContainsString('655 820 190', $bistroFeed);
        $this->assertStringNotContainsString('intolerancia severa', $bistroFeed);
    }

    public function test_ics_feed_returns_404_for_invalid_or_revoked_token(): void
    {
        $tramuntana = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();
        $oldToken = $tramuntana->calendar_token;

        // Invalid token -> 404
        $this->get("/calendar/{$tramuntana->slug}/token_invalido_12345.ics")
            ->assertNotFound();

        // Valid token -> 200
        $this->get("/calendar/{$tramuntana->slug}/{$oldToken}.ics")
            ->assertOk()
            ->assertSee('PD-TRM001');

        // Regenerating token invalidates old token immediately
        $newToken = $tramuntana->regenerateCalendarToken();
        $this->assertNotSame($oldToken, $newToken);

        $this->get("/calendar/{$tramuntana->slug}/{$oldToken}.ics")
            ->assertNotFound();

        $this->get("/calendar/{$tramuntana->slug}/{$newToken}.ics")
            ->assertOk()
            ->assertSee('PD-TRM001');
    }

    public function test_single_event_ics_download_and_app_calendar_sync_page(): void
    {
        $tramuntana = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();
        $marcUser = User::where('email', 'marc@tramuntana.test')->firstOrFail();

        // Individual event .ics download
        $download = $this->get('/calendar/barberia-tramuntana/evento/barberia/PD-TRM001.ics');
        $download->assertOk();
        $this->assertStringContainsString('text/calendar', (string) $download->headers->get('Content-Type'));
        $this->assertStringContainsString('BEGIN:VEVENT', $download->getContent());
        $this->assertStringContainsString('PD-TRM001', $download->getContent());

        // /app calendar sync page displays feed URL
        $this->actingAs($marcUser)
            ->get('/app/barberia-tramuntana/calendar-sync')
            ->assertOk()
            ->assertSee($tramuntana->calendar_token);
    }

    public function test_ics_feed_includes_upcoming_appointment_with_europe_madrid_datetime_and_booking_code(): void
    {
        $tramuntana = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();
        $futureDate = now('Europe/Madrid')->addDays(4)->startOfDay();
        $expectedDatePrefix = $futureDate->format('Ymd');

        TenantContext::runFor($tramuntana, function () use ($futureDate): void {
            $barber = Barber::firstOrFail();
            $service = BarberService::firstOrFail();
            $customer = Customer::firstOrFail();

            Appointment::create([
                'barber_id' => $barber->getKey(),
                'service_id' => $service->getKey(),
                'customer_id' => $customer->getKey(),
                'date' => $futureDate->format('Y-m-d'),
                'start_time' => '14:30:00',
                'end_time' => '15:00:00',
                'status' => Appointment::STATUS_CONFIRMED,
                'booking_code' => 'PD-CAL999',
            ]);
        });

        $token = $tramuntana->ensureCalendarToken();
        $response = $this->get("/calendar/{$tramuntana->slug}/{$token}.ics");

        $response->assertOk();
        $unfolded = str_replace("\r\n ", '', $response->getContent());

        $this->assertStringContainsString('X-WR-TIMEZONE:Europe/Madrid', $unfolded);
        $this->assertStringContainsString('BEGIN:VEVENT', $unfolded);
        $this->assertStringContainsString('UID:barberia-PD-CAL999@prodigitalmallorca.com', $unfolded);
        $this->assertStringContainsString('Código: PD-CAL999', $unfolded);
        $this->assertStringContainsString("DTSTART;TZID=Europe/Madrid:{$expectedDatePrefix}T143000", $unfolded);
        $this->assertStringContainsString("DTEND;TZID=Europe/Madrid:{$expectedDatePrefix}T150000", $unfolded);
        $this->assertStringContainsString('END:VEVENT', $unfolded);
    }

    public function test_calendar_sync_page_and_widget_auto_generate_missing_calendar_token(): void
    {
        $tramuntana = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();
        $marcUser = User::where('email', 'marc@tramuntana.test')->firstOrFail();

        // Simulate legacy tenant with empty calendar_token
        DB::table('tenants')->where('id', $tramuntana->getKey())->update(['calendar_token' => null]);
        $tramuntana->refresh();
        $this->assertNull($tramuntana->calendar_token);

        // Opening CalendarSync page generates and persists a valid token
        $response = $this->actingAs($marcUser)
            ->get('/app/barberia-tramuntana/calendar-sync')
            ->assertOk();

        $tramuntana->refresh();
        $this->assertNotEmpty($tramuntana->calendar_token);
        $response->assertSee($tramuntana->calendar_token);

        $this->get("/calendar/{$tramuntana->slug}/{$tramuntana->calendar_token}.ics")
            ->assertOk()
            ->assertSee('BEGIN:VCALENDAR');

        // Also verify CalendarSyncWidget ensures a token when missing
        DB::table('tenants')->where('id', $tramuntana->getKey())->update(['calendar_token' => '']);
        $tramuntana->refresh();

        $this->actingAs($marcUser);
        Filament::setCurrentPanel(Filament::getPanel('app'));
        Filament::setTenant($tramuntana);

        $widget = Livewire::test(CalendarSyncWidget::class);
        $tramuntana->refresh();

        $this->assertNotEmpty($tramuntana->calendar_token);
        $widget->assertSet('feedUrl', route('calendar.feed', [
            'tenant' => $tramuntana->slug,
            'calendar_token' => $tramuntana->calendar_token,
        ]));
    }
}
