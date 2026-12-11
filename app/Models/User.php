<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasDefaultTenant;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable implements FilamentUser, HasTenants, HasDefaultTenant
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_superadmin',
        'is_sales',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_superadmin' => 'boolean',
            'is_sales' => 'boolean',
        ];
    }

    public function canAccessSales(): bool
    {
        return (bool) ($this->is_sales || $this->is_superadmin);
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return (bool) $this->is_superadmin;
        }

        if ($panel->getId() === 'app') {
            return $this->is_superadmin || $this->tenants()->exists();
        }

        return false;
    }

    public function getTenants(Panel $panel): array|Collection
    {
        if ($this->is_superadmin) {
            return Tenant::orderBy('name')->get();
        }

        return $this->tenants()->orderBy('name')->get();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        if (! $tenant instanceof Tenant) {
            return false;
        }

        if ($this->is_superadmin) {
            return true;
        }

        // Principio de mínimo privilegio: un comercial nunca puede acceder a tenants reales (is_demo = false)
        if ($this->is_sales && ! $tenant->is_demo) {
            return false;
        }

        return $this->tenants()->whereKey($tenant->getKey())->exists();
    }

    /**
     * El propietario es el administrador del negocio (pivot tenant_user.role = owner).
     * Los usuarios de equipo creados por él no lo son.
     */
    public function isOwnerOf(Tenant $tenant): bool
    {
        if ($this->is_superadmin) {
            return true;
        }

        return $this->tenants()
            ->whereKey($tenant->getKey())
            ->wherePivot('role', 'owner')
            ->exists();
    }

    public function getDefaultTenant(Panel $panel): ?Model
    {
        if ($this->is_superadmin) {
            return Tenant::orderBy('name')->first();
        }

        return $this->tenants()->orderBy('name')->first();
    }
}
