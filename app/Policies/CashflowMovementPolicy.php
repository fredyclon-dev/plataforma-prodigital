<?php

namespace App\Policies;

use App\Models\Module;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CashflowMovementPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return [Module::KEY_TESORERIA];
    }

    /**
     * Solo el propietario del negocio puede borrar movimientos de caja.
     * Los usuarios de equipo que él crea solo consultan y registran.
     */
    public function delete(User $user, Model $record): bool
    {
        $tenant = $this->activeTenant();

        return $this->ownsRecord($user, $record)
            && $tenant instanceof Tenant
            && $user->isOwnerOf($tenant);
    }

    public function deleteAny(User $user): bool
    {
        $tenant = $this->activeTenant();

        return $this->canAccessModule($user)
            && $tenant instanceof Tenant
            && $user->isOwnerOf($tenant);
    }
}
