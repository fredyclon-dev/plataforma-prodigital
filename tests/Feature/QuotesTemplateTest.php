<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\PortfolioProject;
use App\Models\QuoteRequest;
use App\Models\ServicePackage;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotesTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_reformas_and_limpieza_pages_render_packages_projects_contact_and_no_external_assets(): void
    {
        // Variante Reformas (/ref/{slug})
        $this->get('/ref/reformas-serra-mallorca')
            ->assertOk()
            ->assertSee('Reformas Serra Mallorca')
            ->assertSee('Cocinas a medida, reformas integrales y suelos especiales en Mallorca')
            ->assertSee('Reforma Integral de Cocina')
            ->assertSee('Pavimento Continuo Microcemento')
            ->assertSee('Reforma Completa de Baño')
            ->assertSee('Cocina Abierta y Microcemento en Santa Catalina')
            ->assertSee('Baño Suite Piedra de Binissalem')
            ->assertSee('https://wa.me/34681220180?text=', false)
            ->assertDontSee('id="galeria"', false)
            ->assertDontSee('fonts.googleapis.com', false)
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('images.unsplash.com', false);

        // Variante Limpieza (/lim/{slug})
        $this->get('/lim/brisa-limpieza-balear')
            ->assertOk()
            ->assertSee('Brisa Limpieza Balear')
            ->assertSee('Limpieza profesional de viviendas, fin de obra y pisos turísticos en Mallorca')
            ->assertSee('Limpieza de Hogar por Horas')
            ->assertSee('Limpieza Fin de Obra')
            ->assertSee('Check-out Alquiler Turístico')
            ->assertSee('Puesta a Punto Fin de Obra Villa 220 m²')
            ->assertSee('https://wa.me/34690310770?text=', false)
            ->assertDontSee('id="galeria"', false)
            ->assertDontSee('fonts.googleapis.com', false)
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('images.unsplash.com', false);
    }

    public function test_optional_project_photo_hero_and_gallery_render_when_configured(): void
    {
        $reformas = Tenant::where('slug', 'reformas-serra-mallorca')->firstOrFail();
        $reformas->update([
            'hero_image_path' => 'tenant-heroes/reformas-hero.jpg',
            'gallery_images' => [
                'tenant-galleries/obra-1.jpg',
                'tenant-galleries/obra-2.jpg',
            ],
        ]);

        TenantContext::runFor($reformas, function (): void {
            PortfolioProject::where('title', 'Cocina Abierta y Microcemento en Santa Catalina')
                ->update(['photo_path' => 'portfolio-projects/cocina-sc.jpg']);
        });

        $this->get('/ref/reformas-serra-mallorca')
            ->assertOk()
            ->assertSee('id="galeria"', false)
            ->assertSee('storage/tenant-heroes/reformas-hero.jpg', false)
            ->assertSee('storage/tenant-galleries/obra-1.jpg', false)
            ->assertSee('storage/tenant-galleries/obra-2.jpg', false)
            ->assertSee('storage/portfolio-projects/cocina-sc.jpg', false);
    }

    public function test_orientative_price_estimation_formula_matches_unit_types_and_persists_quote_with_tenant_id(): void
    {
        $reformas = Tenant::where('slug', 'reformas-serra-mallorca')->firstOrFail();
        $limpieza = Tenant::where('slug', 'brisa-limpieza-balear')->firstOrFail();

        [$microcemento, $bano] = TenantContext::runFor($reformas, fn () => [
            ServicePackage::where('name', 'Pavimento Continuo Microcemento')->firstOrFail(),
            ServicePackage::where('name', 'Reforma Completa de Baño')->firstOrFail(),
        ]);

        [$hogarHoras, $finObra] = TenantContext::runFor($limpieza, fn () => [
            ServicePackage::where('name', 'Limpieza de Hogar por Horas')->firstOrFail(),
            ServicePackage::where('name', 'Limpieza Fin de Obra')->firstOrFail(),
        ]);

        // Verificación directa de fórmula por tipo de unidad
        $this->assertSame(3800.0, $microcemento->estimateTotal(40));   // 95 EUR/m2 * 40 m2
        $this->assertSame(4800.0, $bano->estimateTotal(2));            // 4800 EUR fijo por proyecto
        $this->assertSame(110.0, $hogarHoras->estimateTotal(5));       // 22 EUR/hora * 5 horas
        $this->assertSame(290.0, $finObra->estimateTotal(3));          // 290 EUR fijo por vivienda

        // Envío HTTP Reformas (m2) -> crea QuoteRequest con tenant_id y estimated_budget exacto
        $refResponse = $this->post('/ref/reformas-serra-mallorca/presupuesto', [
            'package_id' => $microcemento->getKey(),
            'service_type' => $microcemento->name,
            'estimated_area_or_hours' => 40,
            'location_zone' => 'Palma · Son Armadams',
            'preferred_date' => now()->addDays(4)->format('Y-m-d'),
            'customer_name' => 'Joan Estelrich',
            'customer_phone' => '681 440 200',
            'details' => 'Salón y pasillo, visita por la tarde.',
        ]);

        $refResponse->assertRedirect();
        $this->followRedirects($refResponse)
            ->assertOk()
            ->assertSee('Solicitud registrada')
            ->assertSee('3.800,00 €')
            ->assertSee('Enviar solicitud por WhatsApp')
            ->assertSee('https://wa.me/34681220180?text=', false);

        $savedRefQuote = TenantContext::runFor($reformas, fn () => QuoteRequest::where('location_zone', 'Palma · Son Armadams')->firstOrFail());
        $this->assertSame($reformas->getKey(), $savedRefQuote->tenant_id);
        $this->assertSame(Module::KEY_REFORMAS, $savedRefQuote->module_key);
        $this->assertSame('3800.00', (string) $savedRefQuote->estimated_budget);

        // Envío HTTP Limpieza (horas) -> crea QuoteRequest con tenant_id y estimated_budget exacto
        $limResponse = $this->post('/lim/brisa-limpieza-balear/presupuesto', [
            'package_id' => $hogarHoras->getKey(),
            'service_type' => $hogarHoras->name,
            'estimated_area_or_hours' => 5,
            'location_zone' => 'Calvià · Santa Ponça',
            'preferred_date' => now()->addDays(2)->format('Y-m-d'),
            'customer_name' => 'Catalina Mas',
            'customer_phone' => '690 550 888',
            'details' => '3 habitaciones y 2 baños.',
        ]);

        $limResponse->assertRedirect();
        $this->followRedirects($limResponse)
            ->assertOk()
            ->assertSee('Solicitud registrada')
            ->assertSee('110,00 €')
            ->assertSee('Enviar solicitud por WhatsApp')
            ->assertSee('https://wa.me/34690310770?text=', false);

        $savedLimQuote = TenantContext::runFor($limpieza, fn () => QuoteRequest::where('location_zone', 'Calvià · Santa Ponça')->firstOrFail());
        $this->assertSame($limpieza->getKey(), $savedLimQuote->tenant_id);
        $this->assertSame(Module::KEY_LIMPIEZA, $savedLimQuote->module_key);
        $this->assertSame('110.00', (string) $savedLimQuote->estimated_budget);
    }

    public function test_public_quotes_enforce_strict_tenant_isolation_for_packages_projects_and_requests(): void
    {
        $otherReformas = Tenant::create([
            'name' => 'Construcciones Inca Nord',
            'slug' => 'construcciones-inca-nord',
            'email' => 'hola@incanord.test',
            'phone' => '971 500 999',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $otherReformas->activateModule(Module::where('key', Module::KEY_REFORMAS)->firstOrFail());

        $otherPackage = TenantContext::runFor($otherReformas, function (): ServicePackage {
            $pkg = ServicePackage::create([
                'module_key' => Module::KEY_REFORMAS,
                'name' => 'Tarifa Privada Inca Nord',
                'unit_type' => ServicePackage::UNIT_M2,
                'base_price' => 450.00,
                'is_active' => true,
            ]);
            PortfolioProject::create([
                'module_key' => Module::KEY_REFORMAS,
                'title' => 'Proyecto Privado Inca Nord',
                'location' => 'Inca',
                'summary' => 'Solo visible en Inca Nord.',
                'completion_days' => 12,
                'is_featured' => true,
            ]);

            return $pkg;
        });

        // Reformas Serra no ve paquetes ni proyectos de Inca Nord
        $this->get('/ref/reformas-serra-mallorca')
            ->assertOk()
            ->assertSee('Reforma Integral de Cocina')
            ->assertDontSee('Tarifa Privada Inca Nord')
            ->assertDontSee('Proyecto Privado Inca Nord');

        // Inca Nord no ve paquetes ni proyectos de Reformas Serra
        $this->get('/ref/construcciones-inca-nord')
            ->assertOk()
            ->assertSee('Tarifa Privada Inca Nord')
            ->assertSee('Proyecto Privado Inca Nord')
            ->assertDontSee('Reforma Integral de Cocina')
            ->assertDontSee('Cocina Abierta y Microcemento en Santa Catalina');

        // POST con package_id de otro tenant es rechazado
        $this->post('/ref/reformas-serra-mallorca/presupuesto', [
            'package_id' => $otherPackage->getKey(),
            'service_type' => $otherPackage->name,
            'estimated_area_or_hours' => 10,
            'location_zone' => 'Palma',
            'customer_name' => 'Intento Cruzado',
            'customer_phone' => '699 000 111',
        ])->assertSessionHasErrors('package_id');

        // Confirmación de una solicitud ajena devuelve 404
        $this->get('/ref/construcciones-inca-nord/presupuesto/PDRF-PLM001')
            ->assertNotFound();
    }

    public function test_reformas_owner_can_access_brand_profile_and_portfolio_projects_isolated(): void
    {
        $toni = User::where('email', 'toni@reformasserra.test')->firstOrFail();

        $this->actingAs($toni)
            ->get('/app/reformas-serra-mallorca/profile')
            ->assertOk()
            ->assertSee('Portada y galería de la web pública');

        $this->actingAs($toni)
            ->get('/app/reformas-serra-mallorca/portfolio-projects')
            ->assertOk()
            ->assertSee('Cocina Abierta y Microcemento en Santa Catalina')
            ->assertDontSee('Puesta a Punto Fin de Obra Villa 220 m²');
    }

    public function test_limpieza_owner_can_access_brand_profile_and_service_packages_isolated(): void
    {
        $laura = User::where('email', 'laura@brisalimpieza.test')->firstOrFail();

        $this->actingAs($laura)
            ->get('/app/brisa-limpieza-balear/profile')
            ->assertOk()
            ->assertSee('Portada y galería de la web pública');

        $this->actingAs($laura)
            ->get('/app/brisa-limpieza-balear/service-packages')
            ->assertOk()
            ->assertSee('Limpieza de Hogar por Horas')
            ->assertDontSee('Reforma Integral de Cocina');
    }
}
