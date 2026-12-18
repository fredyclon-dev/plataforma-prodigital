<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class ProductionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_database_seeder_creates_only_modules_and_env_superadmin(): void
    {
        $originalEnv = $this->app['env'];
        $adminEmail = 'superadmin.prod@ejemplo.test';
        $adminSecret = 'ProdSecret#'.bin2hex(random_bytes(6));

        putenv("ADMIN_EMAIL={$adminEmail}");
        putenv("ADMIN_PASSWORD={$adminSecret}");
        $_ENV['ADMIN_EMAIL'] = $adminEmail;
        $_ENV['ADMIN_PASSWORD'] = $adminSecret;

        try {
            $this->app['env'] = 'production';

            $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])
                ->assertExitCode(0);

            $this->assertSame(9, Module::count());
            $this->assertSame(0, Tenant::count());
            $this->assertSame(0, Tenant::where('is_demo', true)->count());
            $this->assertSame(1, User::count());

            $admin = User::where('email', $adminEmail)->firstOrFail();
            $this->assertTrue($admin->is_superadmin);
            $this->assertTrue(Hash::check($adminSecret, $admin->password));
            $this->assertNull(User::where('email', 'comercial@prodigitalmallorca.com')->first());
        } finally {
            $this->app['env'] = $originalEnv;
            putenv('ADMIN_EMAIL');
            putenv('ADMIN_PASSWORD');
            unset($_ENV['ADMIN_EMAIL'], $_ENV['ADMIN_PASSWORD']);
        }
    }

    public function test_demo_seeder_refuses_to_run_in_production_environment(): void
    {
        $originalEnv = $this->app['env'];

        try {
            $this->app['env'] = 'production';

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('producción');

            $this->app->make(DemoSeeder::class)->run();
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_local_database_seeder_populates_demo_tenants(): void
    {
        $originalEnv = $this->app['env'];

        try {
            $this->app['env'] = 'local';

            $this->seed(DatabaseSeeder::class);

            $this->assertSame(9, Module::count());
            $this->assertGreaterThanOrEqual(8, Tenant::where('is_demo', true)->count());
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
