<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class NoHardcodedPasswordsTest extends TestCase
{
    public function test_no_plain_text_test_passwords_remain_in_code_or_documentation(): void
    {
        $forbiddenSecrets = [
            'ProDigital2026!',
            'Ventas2026!',
            'Barberia2026!',
            'Demo2026!',
        ];

        $filesToScan = collect([
            base_path('DESPLIEGUE.md'),
            base_path('README.md'),
            base_path('.env.example'),
        ])
            ->merge(collect(File::allFiles(database_path('seeders')))->map->getPathname())
            ->merge(collect(File::allFiles(database_path('factories')))->map->getPathname())
            ->merge(collect(File::allFiles(base_path('docs')))->filter(fn ($f) => $f->getExtension() === 'md')->map->getPathname())
            ->merge(collect(File::allFiles(app_path()))->map->getPathname())
            ->filter(fn (string $path) => File::isFile($path));

        foreach ($filesToScan as $filePath) {
            $contents = File::get($filePath);

            foreach ($forbiddenSecrets as $secret) {
                $this->assertStringNotContainsString(
                    $secret,
                    $contents,
                    "El archivo {$filePath} no debe contener contraseñas en texto plano ({$secret})."
                );
            }
        }

        // Seeders must never hardcode literal Hash::make('...') or Hash::make("...") strings
        foreach (File::allFiles(database_path('seeders')) as $seederFile) {
            $contents = File::get($seederFile->getPathname());
            $this->assertDoesNotMatchRegularExpression(
                '/Hash::make\(\s*[\'"][^\'"]+[\'"]\s*\)/',
                $contents,
                "El seeder {$seederFile->getFilename()} no debe contener contraseñas fijas en Hash::make()."
            );
        }
    }
}
