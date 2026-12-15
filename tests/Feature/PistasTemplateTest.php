<?php

namespace Tests\Feature;

use App\Models\CourtBooking;
use App\Models\Module;
use App\Models\SportsCourt;
use App\Models\Tenant;
use App\Models\User;
use App\Support\DemoImages;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PistasTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pistas_page_loads_courts_slots_and_optional_media(): void
    {
        $club = Tenant::where('slug', 'club-pistas-marratxi')->firstOrFail();
        $court = TenantContext::runFor($club, fn () => SportsCourt::where('name', 'Pista Pádel 1 Panorámica')->firstOrFail());

        $response = $this->get('/p/club-pistas-marratxi');
        $response->assertOk()
            ->assertSee('Club Pistas Marratxí')
            ->assertSee('Pista Pádel 1 Panorámica')
            ->assertSee('Campo Fútbol 7 Norte')
            ->assertSee('Pista Fútbol 5 Indoor')
            ->assertSee('Césped azul WPT')
            ->assertSee('24,00 €')
            ->assertSee('storage/demo/pistas/hero.jpg')
            ->assertSee('https://wa.me/34644604880')
            ->assertDontSee('id="galeria"', false);

        // Slots endpoint returns available slots and server rate
        $targetDate = now()->addDays(4)->format('Y-m-d');
        $slotsResponse = $this->getJson('/p/club-pistas-marratxi/slots?court_id='.$court->getKey().'&date='.$targetDate);
        $slotsResponse->assertOk()
            ->assertJsonPath('date', $targetDate)
            ->assertJsonPath('hourly_rate', 24)
            ->assertJsonFragment(['10:00'])
            ->assertJsonFragment(['18:00']);

        // Optional gallery and court photo appear when configured
        $club->update(['gallery_images' => ['demo/pistas/hero.jpg']]);
        TenantContext::runFor($club, fn () => $court->update(['photo_path' => 'sports-courts/padel-1.jpg']));

        $this->get('/p/club-pistas-marratxi')
            ->assertOk()
            ->assertSee('id="galeria"', false)
            ->assertSee('storage/sports-courts/padel-1.jpg');
    }

    public function test_complete_booking_prevents_overlapping_slots_and_calculates_price_server_side(): void
    {
        $club = Tenant::where('slug', 'club-pistas-marratxi')->firstOrFail();
        $court = TenantContext::runFor($club, fn () => SportsCourt::where('name', 'Campo Fútbol 7 Norte')->firstOrFail());
        $bookingDate = now()->addDays(5)->format('Y-m-d');

        // Tampered client price MUST be ignored; server uses court hourly_rate (65.00)
        $response = $this->post('/p/club-pistas-marratxi/reservar', [
            'court_id' => $court->getKey(),
            'date' => $bookingDate,
            'start_time' => '19:00',
            'customer_name' => 'Joan Ferrer',
            'customer_phone' => '644990011',
            'customer_email' => 'joan.ferrer@ejemplo.es',
            'total_price' => 1.00,
            'hourly_rate' => 1.00,
        ]);

        $response->assertRedirect();

        $booking = TenantContext::runFor($club, fn () => CourtBooking::where('court_id', $court->getKey())
            ->whereDate('date', $bookingDate)
            ->where('start_time', '19:00:00')
            ->firstOrFail());

        $this->assertSame($club->getKey(), $booking->tenant_id);
        $this->assertSame($court->getKey(), $booking->court_id);
        $this->assertSame('65.00', (string) $booking->total_price);

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('Pista confirmada')
            ->assertSee($booking->booking_code)
            ->assertSee('65,00 €')
            ->assertSee('Añadir a Google Calendar')
            ->assertSee('Enviar reserva por WhatsApp')
            ->assertSee('https://wa.me/34644604880');

        // Slot 19:00 must no longer appear in /slots
        $slotsAfter = $this->getJson('/p/club-pistas-marratxi/slots?court_id='.$court->getKey().'&date='.$bookingDate);
        $slotsAfter->assertOk();
        $this->assertNotContains('19:00', $slotsAfter->json('slots'));

        // Overlapping booking on same court, date, and slot MUST be rejected
        $overlapResponse = $this->post('/p/club-pistas-marratxi/reservar', [
            'court_id' => $court->getKey(),
            'date' => $bookingDate,
            'start_time' => '19:00',
            'customer_name' => 'Otro Jugador',
            'customer_phone' => '644990022',
        ]);

        $overlapResponse->assertSessionHasErrors('start_time');

        $countInSlot = TenantContext::runFor($club, fn () => CourtBooking::where('court_id', $court->getKey())
            ->whereDate('date', $bookingDate)
            ->where('start_time', '19:00:00')
            ->count());
        $this->assertSame(1, $countInSlot);
    }

    public function test_pistas_strict_tenant_isolation_across_public_routes_and_slots(): void
    {
        $club = Tenant::where('slug', 'club-pistas-marratxi')->firstOrFail();

        $otherClub = Tenant::create([
            'name' => 'Club Pistas Sóller',
            'slug' => 'club-pistas-soller',
            'email' => 'hola@pistassoller.test',
            'phone' => '971 630 100',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $otherClub->activateModule(Module::where('key', Module::KEY_PISTAS)->firstOrFail());

        $otherCourt = TenantContext::runFor($otherClub, fn () => SportsCourt::create([
            'name' => 'Pista Privada Sóller',
            'sport_type' => SportsCourt::SPORT_PADEL,
            'surface' => 'Césped secreto Sóller',
            'hourly_rate' => 30.00,
            'is_covered' => true,
            'is_active' => true,
        ]));

        // Public page of Marratxí never leaks Sóller court
        $this->get('/p/club-pistas-marratxi')
            ->assertOk()
            ->assertSee('Pista Pádel 1 Panorámica')
            ->assertDontSee('Pista Privada Sóller')
            ->assertDontSee('Césped secreto Sóller');

        // Public page of Sóller never leaks Marratxí courts
        $this->get('/p/club-pistas-soller')
            ->assertOk()
            ->assertSee('Pista Privada Sóller')
            ->assertDontSee('Pista Pádel 1 Panorámica');

        $date = now()->addDays(6)->format('Y-m-d');

        // Querying Sóller's court slots through Marratxí's URL is rejected (422)
        $this->getJson('/p/club-pistas-marratxi/slots?court_id='.$otherCourt->getKey().'&date='.$date)
            ->assertStatus(422);

        // Posting a booking on Marratxí with Sóller's court_id is rejected
        $this->post('/p/club-pistas-marratxi/reservar', [
            'court_id' => $otherCourt->getKey(),
            'date' => $date,
            'start_time' => '12:00',
            'customer_name' => 'Intento Cruzado',
            'customer_phone' => '644111222',
        ])->assertSessionHasErrors('court_id');

        $otherBookingsCount = TenantContext::runFor($otherClub, fn () => CourtBooking::count());
        $this->assertSame(0, $otherBookingsCount);

        // Cross-tenant booking confirmation code returns 404
        $marratxiBooking = TenantContext::runFor($club, fn () => CourtBooking::firstOrFail());
        $this->get('/p/club-pistas-soller/reserva/'.$marratxiBooking->booking_code)
            ->assertNotFound();
    }

    public function test_pistas_owner_panel_access_is_isolated(): void
    {
        $xisco = User::where('email', 'xisco@pistasmarratxi.test')->firstOrFail();

        $this->actingAs($xisco)
            ->get('/app/club-pistas-marratxi/sports-courts')
            ->assertOk()
            ->assertSee('Pista Pádel 1 Panorámica');

        $this->actingAs($xisco)
            ->get('/app/club-pistas-marratxi/court-bookings')
            ->assertOk()
            ->assertSee('PDP-MRX001');
    }

    public function test_demo_images_are_installed_idempotently_for_all_six_sectors(): void
    {
        $expectedSectors = [
            'barberia-demo-palma' => 'barberia',
            'atelier-unas-palma' => 'nails',
            'club-pistas-marratxi' => 'pistas',
            'bistro-santa-catalina' => 'restaurante',
            'reformas-serra-mallorca' => 'reformas',
            'brisa-limpieza-balear' => 'limpieza',
        ];

        foreach ($expectedSectors as $slug => $sector) {
            $tenant = Tenant::where('slug', $slug)->firstOrFail();
            $expectedRelative = "demo/{$sector}/hero.jpg";

            $this->assertSame($expectedRelative, $tenant->hero_image_path, "El tenant {$slug} debe tener hero_image_path={$expectedRelative}");
            $this->assertFileExists(storage_path('app/public/'.$expectedRelative));
        }

        // Sectors without demo hero keep null and DemoImages returns null
        $this->assertNull(DemoImages::install('latinos'));
        $this->assertNull(DemoImages::install('distribuidora'));
        $this->assertNull(DemoImages::install('../invalid'));
        $this->assertNull(Tenant::where('slug', 'colmado-latino-palma')->firstOrFail()->hero_image_path);
        $this->assertNull(Tenant::where('slug', 'distribuciones-baleares')->firstOrFail()->hero_image_path);

        // Running db:seed a second time does not fail and does not duplicate files
        $this->seed(DatabaseSeeder::class);

        foreach ($expectedSectors as $slug => $sector) {
            $dir = storage_path("app/public/demo/{$sector}");
            $files = File::files($dir);
            $this->assertCount(1, $files, "No debe haber archivos duplicados en storage/app/public/demo/{$sector}");
            $this->assertSame('hero.jpg', $files[0]->getFilename());
        }
    }

    public function test_all_public_templates_have_zero_external_image_or_cdn_links(): void
    {
        $publicUrls = [
            '/b/barberia-demo-palma',
            '/n/atelier-unas-palma',
            '/p/club-pistas-marratxi',
            '/r/bistro-santa-catalina',
            '/ref/reformas-serra-mallorca',
            '/lim/brisa-limpieza-balear',
            '/l/colmado-latino-palma',
            '/d/distribuciones-baleares',
        ];

        $forbiddenImageOrCdnPatterns = [
            'unsplash',
            'cdn.tailwindcss.com',
            'cdnjs.cloudflare.com',
            'unpkg.com',
            'jsdelivr.net',
            'pexels.com',
            'pixabay.com',
            'picsum.photos',
            'cloudinary.com',
        ];

        foreach ($publicUrls as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $html = strtolower($response->getContent());

            foreach ($forbiddenImageOrCdnPatterns as $pattern) {
                $this->assertStringNotContainsString(
                    $pattern,
                    $html,
                    "La plantilla {$url} no debe contener enlaces externos de imágenes o CDN ({$pattern})."
                );
            }
        }

        // La nueva plantilla de pistas no debe incluir ninguna referencia externa (incluyendo Google Fonts)
        $pistasHtml = strtolower($this->get('/p/club-pistas-marratxi')->assertOk()->getContent());
        $this->assertStringNotContainsString('fonts.googleapis.com', $pistasHtml);
        $this->assertStringNotContainsString('fonts.gstatic.com', $pistasHtml);
    }
}
