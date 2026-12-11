<?php

namespace Tests\Feature;

use App\Models\CashflowMovement;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\CashflowMovementPolicy;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashflowOwnerDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_the_owner_can_delete_cashflow_movements(): void
    {
        $owner = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();

        // Usuario de equipo creado por el propietario: mismo negocio, rol team
        $team = User::factory()->create();
        $tenant->users()->attach($team->getKey(), ['role' => 'team']);

        $movement = TenantContext::runFor($tenant, fn () => CashflowMovement::firstOrFail());
        $policy = new CashflowMovementPolicy();

        TenantContext::runFor($tenant, function () use ($policy, $owner, $team, $movement): void {
            $this->assertTrue($policy->delete($owner, $movement), 'El propietario debe poder borrar');
            $this->assertFalse($policy->delete($team, $movement), 'El equipo no debe poder borrar');
            $this->assertTrue($policy->deleteAny($owner));
            $this->assertFalse($policy->deleteAny($team));
        });
    }

    public function test_team_user_cannot_delete_movements_from_another_tenant(): void
    {
        $owner = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();
        $other = Tenant::where('slug', 'distribuciones-baleares')->firstOrFail();
        $foreignMovement = TenantContext::runFor($other, fn () => CashflowMovement::firstOrFail());

        $policy = new CashflowMovementPolicy();
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();

        TenantContext::runFor($colmado, function () use ($policy, $owner, $foreignMovement): void {
            $this->assertFalse($policy->delete($owner, $foreignMovement), 'Un registro de otro negocio nunca se borra');
        });
    }
}
