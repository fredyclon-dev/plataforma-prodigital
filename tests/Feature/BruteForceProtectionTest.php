<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Filament\Pages\Auth\Login as FilamentLogin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class BruteForceProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        RateLimiter::clear('sales-login');
        RateLimiter::clear('onboarding-register');
    }

    public function test_sales_login_throttles_sixth_attempt_without_revealing_user_existence(): void
    {
        $existingEmailError = null;
        $unknownEmailError = null;

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $email = $attempt % 2 === 0
                ? 'comercial@prodigitalmallorca.com'
                : 'no-existe@prodigitalmallorca.com';

            $response = $this->from('/ventas/login')->post('/ventas/login', [
                'email' => $email,
                'password' => 'clave-incorrecta-'.$attempt,
            ]);

            $response->assertRedirect('/ventas/login');
            $response->assertSessionHasErrors('email');

            $error = session('errors')->first('email');
            if ($attempt % 2 === 0) {
                $existingEmailError = $error;
            } else {
                $unknownEmailError = $error;
            }
        }

        // El error es idéntico exista o no el correo
        $this->assertSame($unknownEmailError, $existingEmailError);

        // El sexto intento consecutivo desde la misma IP recibe 429 Too Many Requests
        $sixth = $this->post('/ventas/login', [
            'email' => 'comercial@prodigitalmallorca.com',
            'password' => 'clave-incorrecta-6',
        ]);

        $sixth->assertStatus(429);
        $this->assertStringNotContainsString('comercial@prodigitalmallorca.com', $sixth->getContent());
    }

    public function test_onboarding_registration_throttles_sixth_attempt_per_ip(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->post('/registro', [
                'business_name' => '',
                'email' => 'invalido',
            ]);

            $this->assertNotSame(429, $response->getStatusCode());
        }

        $this->post('/registro', [
            'business_name' => 'Negocio Extra',
            'email' => 'extra@ejemplo.test',
        ])->assertStatus(429);
    }

    public function test_app_panel_login_throttles_sixth_attempt_without_revealing_user_existence(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('app'));

        $component = Livewire::test(FilamentLogin::class);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $component
                ->fillForm([
                    'email' => $attempt === 1 ? 'marc@tramuntana.test' : 'inexistente@ejemplo.test',
                    'password' => 'incorrecta-'.$attempt,
                ])
                ->call('authenticate')
                ->assertHasFormErrors(['email']);
        }

        // El sexto intento consecutivo (incluso recargando la página) se bloquea con notificación de límite
        Livewire::test(FilamentLogin::class)
            ->fillForm([
                'email' => 'marc@tramuntana.test',
                'password' => 'incorrecta-6',
            ])
            ->call('authenticate')
            ->assertNotified()
            ->assertHasNoFormErrors();

        $this->assertGuest();
    }
}
