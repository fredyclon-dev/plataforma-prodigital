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
            ->assertHasFormErrors(['module_id' => 'unique'])
            ->assertSee('Este negocio ya tiene asignado este módulo.');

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

    public function test_activating_or_creating_same_tenant_module_twice_is_idempotent_with_single_row(): void
    {
        $tenant = Tenant::where('slug', 'barberia-tramuntana')->firstOrFail();
        $barberia = Module::where('key', Module::KEY_BARBERIA)->firstOrFail();

        // 1. Activar dos veces desde el modelo Tenant nunca lanza excepción y deja una sola fila
        $first = $tenant->activateModule($barberia);
        $second = $tenant->activateModule($barberia);

        $this->assertSame($first->getKey(), $second->getKey());
        $this->assertSame(
            1,
            TenantModule::where('tenant_id', $tenant->getKey())
                ->where('module_id', $barberia->getKey())
                ->count()
        );

        // 2. Segunda capa en CreateTenantModule::handleRecordCreation (updateOrCreate) actualiza status y activated_at sin duplicar
        $page = new class extends CreateTenantModule
        {
            /** @param array<string, mixed> $data */
            public function createIdempotently(array $data): TenantModule
            {
                /** @var TenantModule */
                return $this->handleRecordCreation($data);
            }
        };

        $newActivatedAt = now()->addHour()->startOfSecond();

        $suspended = $page->createIdempotently([
            'tenant_id' => $tenant->getKey(),
            'module_id' => $barberia->getKey(),
            'status' => TenantModule::STATUS_SUSPENDED,
            'activated_at' => null,
        ]);

        $this->assertSame($first->getKey(), $suspended->getKey());
        $this->assertSame(TenantModule::STATUS_SUSPENDED, $suspended->status);

        $reactivated = $page->createIdempotently([
            'tenant_id' => $tenant->getKey(),
            'module_id' => $barberia->getKey(),
            'status' => TenantModule::STATUS_ACTIVE,
            'activated_at' => $newActivatedAt,
        ]);

        $this->assertSame($first->getKey(), $reactivated->getKey());
        $this->assertSame(TenantModule::STATUS_ACTIVE, $reactivated->status);
        $this->assertSame($newActivatedAt->toDateTimeString(), $reactivated->activated_at?->toDateTimeString());
        $this->assertSame(
            1,
            TenantModule::where('tenant_id', $tenant->getKey())
                ->where('module_id', $barberia->getKey())
                ->count()
        );
    }
}
