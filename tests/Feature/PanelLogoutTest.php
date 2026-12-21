<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelLogoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_superadmin_post_logout_redirects_to_admin_login_without_403(): void
    {
        $admin = User::where('email', 'admin@prodigitalmallorca.com')->firstOrFail();

        $response = $this->actingAs($admin)->post('/admin/logout');

        $response->assertRedirect(route('filament.admin.auth.login'));
        $this->assertGuest();

        $this->followRedirects($response)->assertOk();
    }

    public function test_business_owner_post_logout_redirects_to_app_login_without_403(): void
    {
        $owner = User::where('email', 'marc@tramuntana.test')->firstOrFail();

        $response = $this->actingAs($owner)->post('/app/logout');

        $response->assertRedirect(route('filament.app.auth.login'));
        $this->assertGuest();

        $this->followRedirects($response)->assertOk();
    }

    public function test_get_admin_logout_redirects_to_admin_login_instead_of_error(): void
    {
        $this->get('/admin/logout')
            ->assertRedirect(route('filament.admin.auth.login'));

        $admin = User::where('email', 'admin@prodigitalmallorca.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/logout')
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_get_app_and_tenant_logout_redirect_to_app_login_instead_of_error(): void
    {
        $this->get('/app/logout')
            ->assertRedirect(route('filament.app.auth.login'));

        $this->get('/app/barberia-tramuntana/logout')
            ->assertRedirect(route('filament.app.auth.login'));

        $owner = User::where('email', 'marc@tramuntana.test')->firstOrFail();

        $this->actingAs($owner)
            ->get('/app/barberia-tramuntana/logout')
            ->assertRedirect(route('filament.app.auth.login'));
    }
}
