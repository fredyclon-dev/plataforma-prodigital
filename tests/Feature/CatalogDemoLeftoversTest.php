<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CatalogDemoLeftoversTest extends TestCase
{
    public function test_no_demo_business_or_warehouse_names_are_hardcoded_in_app_or_resources(): void
    {
        $forbiddenPatterns = [
            'son castell',
            'colmado latino',
            'distribuciones baleares',
            'pere garau',
            'es born',
        ];

        $directories = [
            app_path(),
            resource_path(),
        ];

        foreach ($directories as $directory) {
            foreach (File::allFiles($directory) as $file) {
                $contents = mb_strtolower(File::get($file->getPathname()));

                foreach ($forbiddenPatterns as $pattern) {
                    $this->assertStringNotContainsString(
                        $pattern,
                        $contents,
                        "El archivo {$file->getPathname()} no debe contener texto de demo escrito a mano ({$pattern})."
                    );
                }
            }
        }
    }
}
