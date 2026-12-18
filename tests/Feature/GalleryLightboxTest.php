<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryLightboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_public_templates_render_accessible_lightbox_when_gallery_has_images(): void
    {
        $targets = [
            ['slug' => 'barberia-demo-palma', 'url' => '/b/barberia-demo-palma'],
            ['slug' => 'atelier-unas-palma', 'url' => '/n/atelier-unas-palma'],
            ['slug' => 'reformas-serra-mallorca', 'url' => '/ref/reformas-serra-mallorca'],
            ['slug' => 'brisa-limpieza-balear', 'url' => '/lim/brisa-limpieza-balear'],
            ['slug' => 'colmado-latino-palma', 'url' => '/l/colmado-latino-palma'],
            ['slug' => 'distribuciones-baleares', 'url' => '/d/distribuciones-baleares'],
            ['slug' => 'bistro-santa-catalina', 'url' => '/r/bistro-santa-catalina'],
            ['slug' => 'club-pistas-marratxi', 'url' => '/p/club-pistas-marratxi'],
        ];

        foreach ($targets as $target) {
            $tenant = Tenant::where('slug', $target['slug'])->firstOrFail();
            $tenant->update([
                'gallery_images' => [
                    'tenant-galleries/foto-1.jpg',
                    'tenant-galleries/foto-2.jpg',
                ],
            ]);

            $this->get($target['url'])
                ->assertOk()
                ->assertSee('data-gallery-lightbox-root', false)
                ->assertSee('data-gallery-lightbox', false)
                ->assertSee('role="dialog"', false)
                ->assertSee('aria-modal="true"', false)
                ->assertSee('data-lightbox-prev', false)
                ->assertSee('data-lightbox-next', false)
                ->assertSee('data-lightbox-close', false)
                ->assertSee('data-lightbox-trigger', false)
                ->assertSee('href="'.asset('storage/tenant-galleries/foto-1.jpg').'"', false)
                ->assertSee('href="'.asset('storage/tenant-galleries/foto-2.jpg').'"', false);
        }
    }
}
