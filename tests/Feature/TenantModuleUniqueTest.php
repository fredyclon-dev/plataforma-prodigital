<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\TenantModuleResource\Pages\CreateTenantModule;
use App\Filament\Admin\Resources\TenantModuleResource\Pages\EditTenantModule;
use App\Models\Module;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TenantModuleUniqueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_cannot_assign_duplicate_module_to_same_tenant(): void
    {
        $admin = User::where('email', 'admin@prodigitalmallorca.com')->firstOrFail();
        $tenant = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();
        $barberia = Module::where('key', Module::KEY_BARBERIA)->firstOrFail();

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateTenantModule::class)
            ->fillForm([
                'tenant_id' => $tenant->getKey(),
                'module_id' => $barberia->getKey(),
                'status' => TenantModule::STATUS_ACTIVE,
            ])
            ->call('create')
            ->assertHasFormErrors(['module_id' => 'unique']);

        $this->assertSame(
            1,
            TenantModule::where('tenant_id', $tenant->getKey())
                ->where('module_id', $barberia->getKey())
                ->count()
        );
    }

    public function test_admin_can_assign_new_module_and_edit_existing_assignment(): void
    {
        $admin = User::where('email', 'admin@prodigitalmallorca.com')->firstOrFail();
        $tenant = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();
        $tesoreria = Module::where('key', Module::KEY_TESORERIA)->firstOrFail();

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateTenantModule::class)
            ->fillForm([
                'tenant_id' => $tenant->getKey(),
                'module_id' => $tesoreria->getKey(),
                'status' => TenantModule::STATUS_ACTIVE,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $record = TenantModule::where('tenant_id', $tenant->getKey())
            ->where('module_id', $tesoreria->getKey())
            ->firstOrFail();

        Livewire::test(EditTenantModule::class, ['record' => $record->getKey()])
            ->fillForm([
                'tenant_id' => $tenant->getKey(),
                'module_id' => $tesoreria->getKey(),
                'status' => TenantModule::STATUS_SUSPENDED,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(TenantModule::STATUS_SUSPENDED, $record->fresh()->status);
    }
}
