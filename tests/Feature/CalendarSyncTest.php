<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
