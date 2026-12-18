<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SalesModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unauthenticated_visitor_is_redirected_to_sales_login(): void
    {
        $this->get('/ventas')
            ->assertRedirect('/ventas/login');

        $this->get('/ventas/login')
            ->assertOk()
            ->assertSee('Acceso equipo de ventas');
    }

    public function test_sales_user_can_access_ventas_and_sees_all_eight_demo_sectors(): void
    {
        $salesUser = User::where('email', 'comercial@prodigitalmallorca.com')->firstOrFail();

        $response = $this->actingAs($salesUser)->get('/ventas');

        $response->assertOk();

        // Verifica ventajas transversales
        $response->assertSee('Sincronización de Calendario (.ics y Google Calendar)');
        $response->assertSee('Control de Caja y Tesorería para Gestoría');

        // Verifica los 8 entornos demo activos y sus rutas públicas
        $expectedDemos = [
            ['Barbería Demo Palma', '/b/barberia-demo-palma', '/registro?module=barberia'],
            ['Atelier Uñas Palma', '/n/atelier-unas-palma', '/registro?module=nails'],
            ['Club Pistas Marratxí', '/p/club-pistas-marratxi', '/registro?module=pistas'],
            ['Bistró Santa Catalina', '/r/bistro-santa-catalina', '/registro?module=restaurante'],
            ['Colmado Latino Palma', '/l/colmado-latino-palma', '/registro?module=latinos'],
            ['Distribuciones Baleares 24h', '/d/distribuciones-baleares', '/registro?module=distribuidora'],
            ['Reformas Serra Mallorca', '/ref/reformas-serra-mallorca', '/registro?module=reformas'],
            ['Brisa Limpieza Balear', '/lim/brisa-limpieza-balear', '/registro?module=limpieza'],
        ];

        foreach ($expectedDemos as [$name, $publicPath, $registerPath]) {
            $response->assertSee($name);
            $response->assertSee($publicPath);
            $response->assertSee($registerPath);
        }
    }

    public function test_ventas_catalog_never_exposes_real_non_demo_tenants(): void
    {
        $salesUser = User::where('email', 'comercial@prodigitalmallorca.com')->firstOrFail();

        $response = $this->actingAs($salesUser)->get('/ventas');
        $response->assertOk();

        // Los tenants reales (is_demo = false) JAMÁS deben aparecer en /ventas
        $response->assertDontSee('Barbería Tramuntana');
        $response->assertDontSee('barberia-tramuntana');
        $response->assertDontSee('Salón Santa Catalina');
        $response->assertDontSee('salon-santa-catalina');
    }

    public function test_sales_user_cannot_access_admin_or_real_tenants(): void
    {
        $salesUser = User::where('email', 'comercial@prodigitalmallorca.com')->firstOrFail();
        $realTenant = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();

        $this->assertFalse($realTenant->is_demo);
        $this->assertFalse($salesUser->canAccessTenant($realTenant));

        // 403 en /admin
        $this->actingAs($salesUser)
            ->get('/admin')
            ->assertForbidden();

        // Sin acceso a /app en tenant real (403 o 404 según panel guard)
        $appResponse = $this->actingAs($salesUser)->get('/app/barberia-tramuntana');
        $this->assertContains($appResponse->getStatusCode(), [403, 404]);
    }

    public function test_regular_business_owner_receives_403_on_ventas(): void
    {
        $owner = User::where('email', 'marc@tramuntana.test')->firstOrFail();

        $this->actingAs($owner)
            ->get('/ventas')
            ->assertForbidden();
    }

    public function test_superadmin_can_access_ventas_and_sales_login_flow_works(): void
    {
        $superAdmin = User::where('email', 'admin@prodigitalmallorca.com')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get('/ventas')
            ->assertOk()
            ->assertSee('Dossier Comercial');

        // Login flow dedicado para usuario comercial
        auth()->logout();
        $salesUser = User::where('email', 'comercial@prodigitalmallorca.com')->firstOrFail();
        $temporarySecret = 'TestComercial#'.bin2hex(random_bytes(4));
        $salesUser->update(['password' => Hash::make($temporarySecret)]);

        $this->post('/ventas/login', [
            'email' => 'comercial@prodigitalmallorca.com',
            'password' => $temporarySecret,
        ])->assertRedirect('/ventas');
    }

    public function test_registro_preselects_module_from_query_parameter(): void
    {
        $response = $this->get('/registro?module=pistas');

        $response->assertOk();
        $response->assertSee('Módulo Pistas Deportivas');

        // Verifica que el radio input de 'pistas' lleva el atributo checked
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/value="pistas"[^>]*checked/s', $html);
    }
}
