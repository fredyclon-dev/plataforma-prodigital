<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            if (TenantContext::isBypassed()) {
                return;
            }

            $tenantId = TenantContext::currentId();

            if ($tenantId !== null) {
                $builder->where($builder->getModel()->qualifyColumn('tenant_id'), $tenantId);

                return;
            }

            if (TenantContext::isSuperAdminPanel()) {
                return;
            }

            // Fail closed: outside SuperAdmin /admin or explicit bypass, never leak rows across tenants.
            $builder->whereRaw('1 = 0');
        });

        static::creating(function (Model $model): void {
            $tenantId = TenantContext::currentId();

            if (empty($model->getAttribute('tenant_id')) && $tenantId !== null) {
                $model->setAttribute('tenant_id', $tenantId);
            }

            if (empty($model->getAttribute('tenant_id'))) {
                throw new RuntimeException(
                    sprintf('Aislamiento Multi-Tenant: no se puede crear %s sin tenant_id activo.', static::class)
                );
            }

            if (
                $tenantId !== null
                && ! TenantContext::isBypassed()
                && ! TenantContext::isSuperAdminPanel()
                && (int) $model->getAttribute('tenant_id') !== $tenantId
            ) {
                throw new RuntimeException(
                    sprintf('Aislamiento Multi-Tenant: intento de asignar un tenant_id ajeno al crear %s.', static::class)
                );
            }
        });

        static::updating(function (Model $model): void {
            if (
                $model->isDirty('tenant_id')
                && ! TenantContext::isBypassed()
                && ! TenantContext::isSuperAdminPanel()
            ) {
                throw new RuntimeException(
                    sprintf('Aislamiento Multi-Tenant: no esta permitido modificar tenant_id en %s.', static::class)
                );
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function scopeForTenant(Builder $query, Tenant|int $tenant): Builder
    {
        $tenantId = $tenant instanceof Tenant ? $tenant->getKey() : $tenant;

        return $query->withoutGlobalScope('tenant')
            ->where($this->qualifyColumn('tenant_id'), $tenantId);
    }
}
