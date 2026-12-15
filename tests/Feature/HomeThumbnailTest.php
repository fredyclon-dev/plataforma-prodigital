<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeThumbnailTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_business_with_hero_image_shows_thumbnail_instead_of_color_swatch(): void
    {
        Tenant::create([
            'name' => 'Negocio con foto',
            'slug' => 'negocio-con-foto',
            'email' => 'con-foto@example.test',
            'nif' => 'B10000001',
            'phone' => '971000001',
            'brand_color' => '#123456',
            'status' => Tenant::STATUS_ACTIVE,
            'is_demo' => true,
            'hero_image_path' => 'demo/barberia/hero.jpg',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('src="'.asset('storage/demo/barberia/hero.jpg').'"', false);
    }

    public function test_active_business_without_hero_image_keeps_color_swatch(): void
    {
        Tenant::create([
            'name' => 'Negocio sin foto',
            'slug' => 'negocio-sin-foto',
            'email' => 'sin-foto@example.test',
            'nif' => 'B10000002',
            'phone' => '971000002',
            'brand_color' => '#654321',
            'status' => Tenant::STATUS_ACTIVE,
            'is_demo' => true,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('background-color: #654321;', false);
    }
}
