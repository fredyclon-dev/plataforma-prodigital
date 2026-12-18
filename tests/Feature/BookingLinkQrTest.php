<?php

namespace Tests\Feature;

use App\Filament\App\Pages\BookingLinkQr;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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

    public function test_booking_business_can_download_qr_as_svg_and_renders_png_export(): void
    {
        $owner = User::where('email', 'marc@tramuntana.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();

        $this->actingAs($owner)
            ->get('/app/barberia-tramuntana/booking-link-qr')
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('downloadBookingQrPng', false)
            ->assertSee('Descargar QR en SVG');

        Filament::setCurrentPanel(Filament::getPanel('app'));
        Filament::setTenant($tenant);

        Livewire::test(BookingLinkQr::class)
            ->call('downloadSvg')
            ->assertFileDownloaded(
                'qr-reservas-barberia-tramuntana.svg',
                null,
                'image/svg+xml; charset=utf-8'
            );
    }

    public function test_other_tenant_owner_cannot_access_foreign_booking_qr_page(): void
    {
        $pau = User::where('email', 'pau@santacatalina.test')->firstOrFail();

        $this->actingAs($pau)
            ->get('/app/barberia-tramuntana/booking-link-qr')
            ->assertNotFound();
    }
}
