<?php

namespace Tests\Feature;

use App\Filament\App\Pages\EditTenantProfile;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TenantProfileGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_tenant_profile_saves_up_to_six_gallery_images_in_grid_layout(): void
    {
        Storage::fake('public');

        $owner = User::where('email', 'marc@tramuntana.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();

        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('app'));
        Filament::setTenant($tenant);

        $images = collect(range(1, 6))
            ->map(fn (int $i) => UploadedFile::fake()->image("trabajo-{$i}.jpg", 600, 600))
            ->all();

        Livewire::test(EditTenantProfile::class)
            ->assertFormFieldExists('gallery_images')
            ->fillForm([
                'name' => $tenant->name,
                'email' => $tenant->email,
                'brand_color' => $tenant->brand_color,
                'gallery_images' => $images,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $saved = $tenant->fresh()->gallery_images;
        $this->assertIsArray($saved);
        $this->assertCount(6, $saved);

        foreach ($saved as $path) {
            Storage::disk('public')->assertExists($path);
        }
    }

    public function test_tenant_profile_rejects_more_than_six_gallery_images(): void
    {
        Storage::fake('public');

        $owner = User::where('email', 'marc@tramuntana.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();

        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('app'));
        Filament::setTenant($tenant);

        $sevenImages = collect(range(1, 7))
            ->map(fn (int $i) => UploadedFile::fake()->image("extra-{$i}.jpg", 600, 600))
            ->all();

        Livewire::test(EditTenantProfile::class)
            ->fillForm([
                'name' => $tenant->name,
                'email' => $tenant->email,
                'brand_color' => $tenant->brand_color,
                'gallery_images' => $sevenImages,
            ])
            ->call('save')
            ->assertHasFormErrors(['gallery_images']);
    }
}
