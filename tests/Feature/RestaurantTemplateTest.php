<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\RestaurantCategory;
use App\Models\RestaurantDish;
use App\Models\RestaurantReservation;
use App\Models\RestaurantTable;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_restaurant_page_renders_menu_allergens_contact_and_no_external_assets(): void
    {
        $response = $this->get('/r/bistro-santa-catalina');

        $response->assertOk()
            ->assertSee('Bistró Santa Catalina')
            ->assertSee('Cocina de mercado, brasa y producto local en Santa Catalina')
            ->assertSee('Entrantes de Mercado')
            ->assertSee('Arroces y Principales')
            ->assertSee('Postres de la Casa')
            ->assertSee('Bodega y Bebidas')
            ->assertSee('Coca de Trampó Mallorquín')
            ->assertSee('11,50 €')
            ->assertSee('Contiene Gluten')
            ->assertSee('Arroz Seco de Gamba Roja de Sóller')
            ->assertSee('Pulpo a la Brasa con Patató de Sa Pobla')
            ->assertSee('Carrer de Sant Magí, 42 · Santa Catalina, Palma de Mallorca')
            ->assertSee('https://wa.me/34655820510?text=', false)
            ->assertDontSee('id="galeria"', false)
            ->assertDontSee('fonts.googleapis.com', false)
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('cdn.jsdelivr.net', false)
            ->assertDontSee('images.unsplash.com', false)
            ->assertDontSee('api.qrserver.com', false);
    }

    public function test_public_restaurant_page_renders_optional_dish_photo_hero_and_gallery_when_configured(): void
    {
        $bistro = Tenant::where('slug', 'bistro-santa-catalina')->firstOrFail();
        $bistro->update([
            'hero_image_path' => 'tenant-heroes/bistro-hero.jpg',
            'gallery_images' => [
                'tenant-galleries/bistro-1.jpg',
                'tenant-galleries/bistro-2.jpg',
            ],
        ]);

        TenantContext::runFor($bistro, function (): void {
            RestaurantDish::where('name', 'Coca de Trampó Mallorquín')->update([
                'photo_path' => 'restaurant-dishes/coca-trampo.jpg',
            ]);
        });

        $this->get('/r/bistro-santa-catalina')
            ->assertOk()
            ->assertSee('id="galeria"', false)
            ->assertSee('storage/tenant-heroes/bistro-hero.jpg', false)
            ->assertSee('storage/tenant-galleries/bistro-1.jpg', false)
            ->assertSee('storage/tenant-galleries/bistro-2.jpg', false)
            ->assertSee('storage/restaurant-dishes/coca-trampo.jpg', false);
    }

    public function test_public_restaurant_reservation_flow_assigns_table_prevents_overbooking_and_links_whatsapp_and_calendar(): void
    {
        $bistro = Tenant::where('slug', 'bistro-santa-catalina')->firstOrFail();
        $dateStr = now()->addDays(9)->format('Y-m-d');

        // 1. Consultar turnos disponibles para 4 personas en terraza (solo existe Terraza 01 de capacidad 4)
        $slotsResponse = $this->getJson('/r/bistro-santa-catalina/slots?'.http_build_query([
            'date' => $dateStr,
            'party_size' => 4,
            'zone_preference' => RestaurantReservation::ZONE_TERRAZA,
        ]));

        $slotsResponse->assertOk()
            ->assertJsonStructure(['date', 'slots']);

        $slots = $slotsResponse->json('slots');
        $this->assertContains('21:00', $slots);

        // 2. Confirmar reserva completa
        $storeResponse = $this->post('/r/bistro-santa-catalina/reservar', [
            'date' => $dateStr,
            'time_slot' => '21:00',
            'party_size' => 4,
            'zone_preference' => RestaurantReservation::ZONE_TERRAZA,
            'customer_name' => 'Pere Bauzà',
            'customer_phone' => '612 889 301',
            'customer_email' => 'pere.bauza@ejemplo.es',
            'notes' => '1 persona celíaca',
        ]);

        $storeResponse->assertRedirect();

        $this->followRedirects($storeResponse)
            ->assertOk()
            ->assertSee('Mesa confirmada')
            ->assertSee('4 personas')
            ->assertSee('Terraza 01')
            ->assertSee('Pere Bauzà')
            ->assertSee('1 persona celíaca')
            ->assertSee('Enviar reserva por WhatsApp')
            ->assertSee('https://wa.me/34655820510?text=', false)
            ->assertSee('Añadir a Google Calendar')
            ->assertSee('calendar.google.com/calendar/render')
            ->assertSee('Descargar evento .ics');

        // 3. Al haberse ocupado la única mesa de terraza para 4 comensales, las 21:00 ya no está disponible ni permite duplicado
        $afterSlots = $this->getJson('/r/bistro-santa-catalina/slots?'.http_build_query([
            'date' => $dateStr,
            'party_size' => 4,
            'zone_preference' => RestaurantReservation::ZONE_TERRAZA,
        ]))->assertOk()->json('slots');

        $this->assertNotContains('21:00', $afterSlots);

        $this->post('/r/bistro-santa-catalina/reservar', [
            'date' => $dateStr,
            'time_slot' => '21:00',
            'party_size' => 4,
            'zone_preference' => RestaurantReservation::ZONE_TERRAZA,
            'customer_name' => 'Segundo Intento',
            'customer_phone' => '612 889 999',
        ])->assertSessionHasErrors('time_slot');

        $count = TenantContext::runFor($bistro, fn () => RestaurantReservation::whereDate('date', $dateStr)
            ->where('time_slot', '21:00:00')
            ->count());

        $this->assertSame(1, $count);
    }

    public function test_public_restaurant_menu_and_tables_enforce_strict_tenant_isolation(): void
    {
        $otherRest = Tenant::create([
            'name' => 'Forn de Sóller',
            'slug' => 'forn-de-soller',
            'email' => 'hola@forndesoller.test',
            'phone' => '971 630 222',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $otherRest->activateModule(Module::where('key', Module::KEY_RESTAURANTE)->firstOrFail());

        TenantContext::runFor($otherRest, function (): void {
            $cat = RestaurantCategory::create([
                'name' => 'Especialidades de Sóller',
                'sort_order' => 1,
                'is_active' => true,
            ]);
            RestaurantDish::create([
                'category_id' => $cat->getKey(),
                'name' => 'Frit Mallorquí Privado Sóller',
                'description' => 'Receta exclusiva de Sóller.',
                'price' => 17.50,
                'is_available' => true,
            ]);
            RestaurantTable::create([
                'name' => 'Mesa VIP Sóller 01',
                'capacity' => 8,
                'zone' => RestaurantTable::ZONE_TERRAZA,
                'is_active' => true,
            ]);
        });

        // Bistró no ve categorías, platos ni mesas de Sóller
        $this->get('/r/bistro-santa-catalina')
            ->assertOk()
            ->assertSee('Coca de Trampó Mallorquín')
            ->assertDontSee('Especialidades de Sóller')
            ->assertDontSee('Frit Mallorquí Privado Sóller');

        // Sóller no ve categorías ni platos de Bistró
        $this->get('/r/forn-de-soller')
            ->assertOk()
            ->assertSee('Especialidades de Sóller')
            ->assertSee('Frit Mallorquí Privado Sóller')
            ->assertDontSee('Coca de Trampó Mallorquín')
            ->assertDontSee('Arroz Seco de Gamba Roja de Sóller');

        // Aislamiento de mesas: Bistró no tiene mesa de capacidad 8, así que no debe tomar la mesa VIP de 8 plazas de Sóller
        $dateStr = now()->addDays(10)->format('Y-m-d');
        $bistroSlotsForEight = $this->getJson('/r/bistro-santa-catalina/slots?'.http_build_query([
            'date' => $dateStr,
            'party_size' => 8,
            'zone_preference' => RestaurantReservation::ZONE_TERRAZA,
        ]))->assertOk()->json('slots');

        $this->assertSame([], $bistroSlotsForEight);

        $sollerSlotsForEight = $this->getJson('/r/forn-de-soller/slots?'.http_build_query([
            'date' => $dateStr,
            'party_size' => 8,
            'zone_preference' => RestaurantReservation::ZONE_TERRAZA,
        ]))->assertOk()->json('slots');

        $this->assertNotEmpty($sollerSlotsForEight);
    }

    public function test_restaurant_owner_can_access_brand_profile_dishes_and_tables_in_panel(): void
    {
        $owner = User::where('email', 'maria@bistrosantacatalina.test')->firstOrFail();

        $this->actingAs($owner)
            ->get('/app/bistro-santa-catalina/profile')
            ->assertOk()
            ->assertSee('Portada y galería de la web pública')
            ->assertSee('Contacto, dirección y horario');

        $this->actingAs($owner)
            ->get('/app/bistro-santa-catalina/restaurant-dishes')
            ->assertOk()
            ->assertSee('Coca de Trampó Mallorquín')
            ->assertSee('Pulpo a la Brasa con Patató de Sa Pobla');

        $this->actingAs($owner)
            ->get('/app/bistro-santa-catalina/restaurant-tables')
            ->assertOk()
            ->assertSee('Terraza 01')
            ->assertSee('Sala 01');
    }
}
