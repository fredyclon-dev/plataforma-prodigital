<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitado_en_contrato_de_registro_va_al_login_del_panel_y_guarda_la_url(): void
    {
        $url = '/registro/negocio-de-prueba/contrato';

        $this->get($url)
            ->assertRedirect(route('filament.app.auth.login'))
            ->assertSessionHas('url.intended', url($url));
    }

    public function test_invitado_en_pago_de_registro_va_al_login_del_panel(): void
    {
        $this->get('/registro/negocio-de-prueba/pago')
            ->assertRedirect(route('filament.app.auth.login'));
    }

    public function test_invitado_en_exportacion_csv_va_al_login_del_panel(): void
    {
        $this->get('/app/negocio-de-prueba/tesoreria/exportar-csv')
            ->assertRedirect(route('filament.app.auth.login'));
    }

    public function test_invitado_en_ventas_va_al_login_comercial(): void
    {
        $this->post('/ventas/logout')
            ->assertRedirect(route('sales.login'));
    }

    public function test_peticion_json_de_invitado_recibe_401_sin_redireccion(): void
    {
        $this->getJson('/registro/negocio-de-prueba/pago')
            ->assertUnauthorized();
    }
}
