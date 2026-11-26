<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModulePolicy
{
    /**
     * @return array<int, string>
     */
    abstract protected function allowedModuleKeys(): array;

    protected function activeTenant(): ?Tenant
    {
        return TenantContext::current();
    }

    protected function canAccessModule(User $user): bool
    {
        $tenant = $this->activeTenant();

        if (! $tenant) {
            return false;
        }

        if (! $user->canAccessTenant($tenant)) {
            return false;
        }

        return $tenant->hasAnyActiveModule($this->allowedModuleKeys());
    }

    protected function ownsRecord(User $user, Model $record): bool
    {
        if (! $this->canAccessModule($user)) {
            return false;
        }

        $tenant = $this->activeTenant();

        return $tenant !== null && (int) $record->getAttribute('tenant_id') === (int) $tenant->getKey();
    }

    public function viewAny(User $user): bool
    {
        return $this->canAccessModule($user);
    }

    public function create(User $user): bool
    {
        return $this->canAccessModule($user);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->ownsRecord($user, $record);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->ownsRecord($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->ownsRecord($user, $record);
    }

    public function deleteAny(User $user): bool
    {
        return $this->canAccessModule($user);
    }
}
