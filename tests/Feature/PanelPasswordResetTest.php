<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Filament\Notifications\Auth\ResetPassword as ResetPasswordNotification;
use Filament\Pages\Auth\PasswordReset\RequestPasswordReset;
use Filament\Pages\Auth\PasswordReset\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class PanelPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_and_app_login_pages_expose_password_reset_links(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('/admin/password-reset/request');

        $this->get('/admin/password-reset/request')
            ->assertOk();

        $this->get('/app/login')
            ->assertOk()
            ->assertSee('/app/password-reset/request');

        $this->get('/app/password-reset/request')
            ->assertOk();
    }

    public function test_app_user_can_request_reset_link_and_change_password(): void
    {
        Notification::fake();

        $user = User::where('email', 'marc@tramuntana.test')->firstOrFail();

        Filament::setCurrentPanel(Filament::getPanel('app'));

        Livewire::test(RequestPasswordReset::class)
            ->fillForm([
                'email' => $user->email,
            ])
            ->call('request')
            ->assertHasNoFormErrors();

        $capturedUrl = null;
        $capturedToken = null;

        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification, array $channels, User $notifiable) use ($user, &$capturedUrl, &$capturedToken): bool {
                $mail = $notification->toMail($notifiable);
                $capturedUrl = $notification->url;
                $capturedToken = $notification->token;

                return $notifiable->email === $user->email
                    && in_array('mail', $channels, true)
                    && str_contains((string) $notification->url, '/app/password-reset/reset')
                    && $mail->actionUrl === $notification->url;
            }
        );

        $this->assertNotNull($capturedUrl);
        $this->assertNotNull($capturedToken);

        $this->get($capturedUrl)->assertOk();

        Livewire::withQueryParams(['email' => $user->email, 'token' => $capturedToken])
            ->test(ResetPassword::class, ['email' => $user->email, 'token' => $capturedToken])
            ->fillForm([
                'email' => $user->email,
                'password' => 'NuevaClaveSegura2026!',
                'passwordConfirmation' => 'NuevaClaveSegura2026!',
            ])
            ->call('resetPassword')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.app.auth.login'));

        $this->assertTrue(Hash::check('NuevaClaveSegura2026!', $user->fresh()->password));
    }

    public function test_admin_user_can_request_reset_link_and_change_password(): void
    {
        Notification::fake();

        $admin = User::where('email', 'admin@prodigitalmallorca.com')->firstOrFail();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(RequestPasswordReset::class)
            ->fillForm([
                'email' => $admin->email,
            ])
            ->call('request')
            ->assertHasNoFormErrors();

        $capturedUrl = null;
        $capturedToken = null;

        Notification::assertSentTo(
            $admin,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification, array $channels, User $notifiable) use ($admin, &$capturedUrl, &$capturedToken): bool {
                $capturedUrl = $notification->url;
                $capturedToken = $notification->token;

                return $notifiable->email === $admin->email
                    && str_contains((string) $notification->url, '/admin/password-reset/reset');
            }
        );

        $this->assertNotNull($capturedUrl);
        $this->get($capturedUrl)->assertOk();

        Livewire::withQueryParams(['email' => $admin->email, 'token' => $capturedToken])
            ->test(ResetPassword::class, ['email' => $admin->email, 'token' => $capturedToken])
            ->fillForm([
                'email' => $admin->email,
                'password' => 'AdminNuevaClave2026!',
                'passwordConfirmation' => 'AdminNuevaClave2026!',
            ])
            ->call('resetPassword')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.admin.auth.login'));

        $this->assertTrue(Hash::check('AdminNuevaClave2026!', $admin->fresh()->password));
    }
}
