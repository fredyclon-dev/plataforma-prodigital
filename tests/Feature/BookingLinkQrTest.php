<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingLinkQrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_booking_business_sees_public_link_qr_and_flyer(): void
    {
        $owner = User::where('email', 'marc@tramuntana.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();

        $this->actingAs($owner)
            ->get('/app/barberia-tramuntana/booking-link-qr')
            ->assertOk()
            ->assertSee('/b/barberia-tramuntana')
            ->assertSee('Descargar QR en PNG')
            ->assertSee('Flyer publicitario')
            ->assertSee($tenant->name);
    }

    public function test_business_without_booking_module_gets_no_link_page(): void
    {
        $owner = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();

        $this->actingAs($owner)
            ->get('/app/colmado-latino-palma/booking-link-qr')
            ->assertForbidden();
    }
}
