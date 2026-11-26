<?php

namespace App\Policies;

use App\Models\Contract;
use App\Models\User;
use App\Support\TenantContext;

class ContractPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->is_superadmin) {
            return true;
        }

        $tenant = TenantContext::current();

        return $tenant !== null && $user->canAccessTenant($tenant);
    }

    public function view(User $user, Contract $contract): bool
    {
        if ($user->is_superadmin) {
            return true;
        }

        $tenant = TenantContext::current();

        return $tenant !== null
            && $user->canAccessTenant($tenant)
            && (int) $contract->tenant_id === (int) $tenant->getKey();
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_superadmin;
    }

    public function update(User $user, Contract $contract): bool
    {
        return (bool) $user->is_superadmin;
    }

    public function delete(User $user, Contract $contract): bool
    {
        return (bool) $user->is_superadmin;
    }
}
