<?php

namespace Tests\Feature;

use App\Filament\App\Pages\CalendarSync;
use App\Filament\App\Pages\RestaurantMenuQr;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class DomainUrlsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_calendar_qr_and_booking_urls_follow_app_url_domain(): void
    {
        $productionDomain = 'https://app.prodigitalmallorca.com';
        config(['app.url' => $productionDomain]);
        URL::forceRootUrl($productionDomain);
        URL::forceScheme('https');

        try {
            $barberTenant = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();
            $barberOwner = User::where('email', 'marc@tramuntana.test')->firstOrFail();

            // 1. URL pública de reserva
            $this->assertSame(
                "{$productionDomain}/b/barberia-tramuntana",
                $barberTenant->primaryPublicUrl()
            );

            // 2. URL de feed de calendario (.ics) en ruta y en CalendarSync
            $expectedFeedUrl = "{$productionDomain}/calendar/barberia-tramuntana/{$barberTenant->calendar_token}.ics";
            $this->assertSame(
                $expectedFeedUrl,
                route('calendar.feed', [
                    'tenant' => $barberTenant->slug,
                    'calendar_token' => $barberTenant->calendar_token,
                ])
            );

            $this->actingAs($barberOwner);
            Filament::setCurrentPanel(Filament::getPanel('app'));
            Filament::setTenant($barberTenant);

            Livewire::test(CalendarSync::class)
                ->assertSet('feedUrl', $expectedFeedUrl);

            // 3. URL de destino del QR en panel de restaurante
            $bistro = Tenant::where('slug', 'bistro-santa-catalina')->firstOrFail();
            $maria = User::where('email', 'maria@bistrosantacatalina.test')->firstOrFail();

            $this->actingAs($maria);
            Filament::setTenant($bistro);

            Livewire::test(RestaurantMenuQr::class)
                ->assertSet('menuUrl', "{$productionDomain}/r/bistro-santa-catalina");
        } finally {
            URL::forceRootUrl(null);
            URL::forceScheme(null);
        }
    }

    public function test_no_hardcoded_staging_domain_exists_in_app_resources_or_config(): void
    {
        $directories = [
            app_path(),
            resource_path(),
            config_path(),
        ];

        foreach ($directories as $directory) {
            foreach (File::allFiles($directory) as $file) {
                $this->assertStringNotContainsString(
                    'staging.prodigitalmallorca.com',
                    File::get($file->getPathname()),
                    "No debe haber referencias fijas a staging.prodigitalmallorca.com en {$file->getPathname()}."
                );
            }
        }
    }
}
