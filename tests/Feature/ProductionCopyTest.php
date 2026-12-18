<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_hides_businesses_section_when_no_active_tenants_exist(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Negocios activos en entorno local')
            ->assertDontSee('Negocios en la plataforma');
    }

    public function test_home_uses_neutral_heading_and_marks_only_demo_tenants(): void
    {
        $module = Module::create([
            'key' => Module::KEY_BARBERIA,
            'name' => 'Módulo Barbería y Reservas',
            'monthly_price' => 20.00,
            'is_active' => true,
        ]);

        $realTenant = Tenant::create([
            'name' => 'Barbería Real Palma',
            'slug' => 'barberia-real-palma',
            'email' => 'hola@barberiareal.test',
            'status' => Tenant::STATUS_ACTIVE,
            'is_demo' => false,
        ]);
        $realTenant->activateModule($module);

        $demoTenant = Tenant::create([
            'name' => 'Barbería Ejemplo Palma',
            'slug' => 'barberia-ejemplo-palma',
            'email' => 'demo@barberiaejemplo.test',
            'status' => Tenant::STATUS_ACTIVE,
            'is_demo' => true,
        ]);
        $demoTenant->activateModule($module);

        $this->get('/')
            ->assertOk()
            ->assertSee('Negocios en la plataforma')
            ->assertDontSee('Negocios activos en entorno local')
            ->assertSee('/b/barberia-real-palma')
            ->assertDontSee('/b/barberia-real-palma · Demo')
            ->assertSee('/b/barberia-ejemplo-palma · Demo');
    }
}
