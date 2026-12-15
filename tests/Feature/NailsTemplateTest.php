<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\NailAppointment;
use App\Models\NailService;
use App\Models\NailSpecialist;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NailsTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_nails_page_renders_brand_services_specialists_contact_and_no_external_assets(): void
    {
        $response = $this->get('/n/atelier-unas-palma');

        $response->assertOk()
            ->assertSee('Atelier Uñas Palma')
            ->assertSee('Manicura de autor, acrílico y nail art en Palma')
            ->assertSee('Manicura Rusa Semipermanente')
            ->assertSee('34,00 €')
            ->assertSee('60 minutos')
            ->assertSee('Refuerzo BIAB + Color Nude')
            ->assertSee('Pedicura Spa Completa')
            ->assertSee('Clara Muntaner')
            ->assertSee('Sofía Riera')
            ->assertSee('Valeria Pons')
            ->assertSee('Av. de Jaume III, 19 · Palma de Mallorca')
            ->assertSee('https://wa.me/34633110340?text=', false)
            ->assertDontSee('id="galeria"', false)
            ->assertDontSee('fonts.googleapis.com', false)
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('images.unsplash.com', false);
    }

    public function test_public_nails_page_shows_optional_gallery_and_specialist_photo_when_configured(): void
    {
        $atelier = Tenant::where('slug', 'atelier-unas-palma')->firstOrFail();
        $atelier->update([
            'hero_image_path' => 'tenant-heroes/atelier-hero.jpg',
            'gallery_images' => [
                'tenant-galleries/nails-1.jpg',
                'tenant-galleries/nails-2.jpg',
            ],
        ]);

        TenantContext::runFor($atelier, function (): void {
            NailSpecialist::where('name', 'Clara Muntaner')->update([
                'photo_path' => 'nail-specialist-photos/clara.jpg',
            ]);
        });

        $this->get('/n/atelier-unas-palma')
            ->assertOk()
            ->assertSee('id="galeria"', false)
            ->assertSee('storage/tenant-heroes/atelier-hero.jpg', false)
            ->assertSee('storage/tenant-galleries/nails-1.jpg', false)
            ->assertSee('storage/tenant-galleries/nails-2.jpg', false)
            ->assertSee('storage/nail-specialist-photos/clara.jpg', false);
    }

    public function test_public_nails_complete_booking_flow_prevents_double_booking_and_links_whatsapp_and_calendar(): void
    {
        $atelier = Tenant::where('slug', 'atelier-unas-palma')->firstOrFail();

        $service = TenantContext::runFor($atelier, fn () => NailService::where('name', 'Manicura Rusa Semipermanente')->firstOrFail());
        $specialist = TenantContext::runFor($atelier, fn () => NailSpecialist::where('name', 'Clara Muntaner')->firstOrFail());

        $bookingDate = now()->addDays(7);
        if ($bookingDate->isSunday()) {
            $bookingDate->addDay();
        }
        $dateStr = $bookingDate->format('Y-m-d');

        // 1. Consultar huecos disponibles
        $slotsResponse = $this->getJson('/n/atelier-unas-palma/slots?'.http_build_query([
            'service_id' => $service->getKey(),
            'specialist_id' => $specialist->getKey(),
            'date' => $dateStr,
        ]));

        $slotsResponse->assertOk()
            ->assertJsonStructure(['date', 'duration_minutes', 'slots']);

        $slots = $slotsResponse->json('slots');
        $this->assertNotEmpty($slots);
        $chosenSlot = $slots[0];

        // 2. Confirmar reserva completa
        $storeResponse = $this->post('/n/atelier-unas-palma/reservar', [
            'service_id' => $service->getKey(),
            'specialist_id' => $specialist->getKey(),
            'date' => $dateStr,
            'start_time' => $chosenSlot,
            'customer_name' => 'Marina Obrador',
            'customer_phone' => '644 900 123',
            'customer_email' => 'marina.obrador@ejemplo.es',
            'notes' => 'Forma almendrada · Tonos nude / milky',
        ]);

        $storeResponse->assertRedirect();

        $this->followRedirects($storeResponse)
            ->assertOk()
            ->assertSee('Cita confirmada')
            ->assertSee('Manicura Rusa Semipermanente')
            ->assertSee('Clara Muntaner')
            ->assertSee('Marina Obrador')
            ->assertSee('Forma almendrada · Tonos nude / milky')
            ->assertSee('Enviar cita por WhatsApp')
            ->assertSee('https://wa.me/34633110340?text=', false)
            ->assertSee('Añadir a Google Calendar')
            ->assertSee('calendar.google.com/calendar/render')
            ->assertSee('Descargar evento .ics');

        // 3. Verificar que el mismo slot ya no se puede volver a reservar
        $this->post('/n/atelier-unas-palma/reservar', [
            'service_id' => $service->getKey(),
            'specialist_id' => $specialist->getKey(),
            'date' => $dateStr,
            'start_time' => $chosenSlot,
            'customer_name' => 'Otra Clienta',
            'customer_phone' => '644 900 999',
        ])->assertSessionHasErrors('start_time');

        $count = TenantContext::runFor($atelier, fn () => NailAppointment::where('specialist_id', $specialist->getKey())
            ->whereDate('date', $dateStr)
            ->where('start_time', $chosenSlot.':00')
            ->count());

        $this->assertSame(1, $count);
    }

    public function test_public_nails_pages_and_endpoints_enforce_strict_tenant_isolation(): void
    {
        $atelier = Tenant::where('slug', 'atelier-unas-palma')->firstOrFail();

        $otherSalon = Tenant::create([
            'name' => 'Estudio Uñas Sóller',
            'slug' => 'estudio-unas-soller',
            'email' => 'hola@unassoller.test',
            'phone' => '971 630 111',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $otherSalon->activateModule(Module::where('key', Module::KEY_NAILS)->firstOrFail());

        [$otherService, $otherSpecialist] = TenantContext::runFor($otherSalon, function (): array {
            $svc = NailService::create([
                'name' => 'Tratamiento Exclusivo Sóller',
                'category' => NailService::CATEGORY_MANICURA,
                'duration_minutes' => 50,
                'price' => 39.00,
                'is_active' => true,
            ]);
            $sp = NailSpecialist::create([
                'name' => 'Neus Soler Privada',
                'specialty' => 'Solo Sóller',
                'is_active' => true,
            ]);

            return [$svc, $sp];
        });

        // Atelier no ve servicios ni especialistas de Sóller
        $this->get('/n/atelier-unas-palma')
            ->assertOk()
            ->assertSee('Manicura Rusa Semipermanente')
            ->assertSee('Clara Muntaner')
            ->assertDontSee('Tratamiento Exclusivo Sóller')
            ->assertDontSee('Neus Soler Privada');

        // Sóller no ve servicios ni especialistas de Atelier
        $this->get('/n/estudio-unas-soller')
            ->assertOk()
            ->assertSee('Tratamiento Exclusivo Sóller')
            ->assertSee('Neus Soler Privada')
            ->assertDontSee('Manicura Rusa Semipermanente')
            ->assertDontSee('Clara Muntaner');

        $bookingDate = now()->addDays(8);
        if ($bookingDate->isSunday()) {
            $bookingDate->addDay();
        }
        $dateStr = $bookingDate->format('Y-m-d');

        // Endpoint /slots rechaza IDs de otro negocio
        $ownService = TenantContext::runFor($atelier, fn () => NailService::firstOrFail());
        $this->getJson('/n/atelier-unas-palma/slots?'.http_build_query([
            'service_id' => $ownService->getKey(),
            'specialist_id' => $otherSpecialist->getKey(),
            'date' => $dateStr,
        ]))->assertStatus(422);

        $ownSpecialist = TenantContext::runFor($atelier, fn () => NailSpecialist::firstOrFail());
        $this->getJson('/n/atelier-unas-palma/slots?'.http_build_query([
            'service_id' => $otherService->getKey(),
            'specialist_id' => $ownSpecialist->getKey(),
            'date' => $dateStr,
        ]))->assertStatus(422);

        // Endpoint POST /reservar rechaza servicio de otro negocio
        $this->post('/n/atelier-unas-palma/reservar', [
            'service_id' => $otherService->getKey(),
            'specialist_id' => $ownSpecialist->getKey(),
            'date' => $dateStr,
            'start_time' => '10:00',
            'customer_name' => 'Intento Cruzado',
            'customer_phone' => '699 111 222',
        ])->assertSessionHasErrors('service_id');
    }

    public function test_nails_owner_can_access_brand_profile_and_specialists_panel(): void
    {
        $owner = User::where('email', 'clara@atelierunas.test')->firstOrFail();

        $this->actingAs($owner)
            ->get('/app/atelier-unas-palma/profile')
            ->assertOk()
            ->assertSee('Portada y galería de la web pública')
            ->assertSee('Contacto, dirección y horario');

        $this->actingAs($owner)
            ->get('/app/atelier-unas-palma/nail-specialists')
            ->assertOk()
            ->assertSee('Clara Muntaner')
            ->assertSee('Sofía Riera')
            ->assertSee('Valeria Pons');
    }
}
