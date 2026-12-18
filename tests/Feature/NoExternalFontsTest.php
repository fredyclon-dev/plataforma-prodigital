<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoExternalFontsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_local_woff2_font_files_exist_in_public_fonts(): void
    {
        $expectedFiles = [
            'playfair-display-latin.woff2',
            'playfair-display-latin-ext.woff2',
            'plus-jakarta-sans-latin.woff2',
            'plus-jakarta-sans-latin-ext.woff2',
            'space-grotesk-latin.woff2',
            'space-grotesk-latin-ext.woff2',
        ];

        foreach ($expectedFiles as $file) {
            $fullPath = public_path('fonts/'.$file);
            $this->assertFileExists($fullPath);
            $this->assertGreaterThan(1000, filesize($fullPath));
        }
    }

    public function test_no_served_public_or_editorial_view_contains_google_fonts_links(): void
    {
        $urls = [
            '/',
            '/registro',
            '/ventas/login',
            '/b/barberia-demo-palma',
            '/n/atelier-unas-palma',
            '/p/club-pistas-marratxi',
            '/r/bistro-santa-catalina',
            '/ref/reformas-serra-mallorca',
            '/lim/brisa-limpieza-balear',
            '/l/colmado-latino-palma',
            '/d/distribuciones-baleares',
        ];

        foreach ($urls as $url) {
            $html = strtolower($this->get($url)->assertOk()->getContent());

            $this->assertStringNotContainsString(
                'fonts.googleapis.com',
                $html,
                "La vista {$url} no debe cargar fuentes desde fonts.googleapis.com."
            );
            $this->assertStringNotContainsString(
                'fonts.gstatic.com',
                $html,
                "La vista {$url} no debe cargar fuentes desde fonts.gstatic.com."
            );
        }
    }
}
