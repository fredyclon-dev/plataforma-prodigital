<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_home_envia_cabeceras_de_seguridad(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_csp_permite_redirigir_formularios_solo_a_stripe_checkout(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("form-action 'self' https://checkout.stripe.com", $csp);
        $this->assertStringNotContainsString('form-action *', $csp);
        $this->assertStringNotContainsString('form-action https:', $csp);
    }

    public function test_ventas_login_envia_cabeceras_de_seguridad(): void
    {
        $this->get('/ventas/login')->assertHeader('X-Frame-Options', 'DENY');
    }
}
