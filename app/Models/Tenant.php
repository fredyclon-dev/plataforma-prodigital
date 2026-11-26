<?php

namespace App\Models;

use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tenant extends Model implements HasName
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'name',
        'slug',
        'nif',
        'email',
        'phone',
        'brand_color',
        'logo_path',
        'status',
        'stripe_customer_id',
        'subscription_status',
    ];

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant): void {
            if (empty($tenant->slug)) {
                $tenant->slug = self::generateUniqueSlug($tenant->name);
            }
            if (empty($tenant->brand_color)) {
                $tenant->brand_color = '#1B4332';
            }
        });
    }

    public static function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'negocio';
        $slug = $base;
        $counter = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tenant_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'tenant_module')
            ->withPivot(['id', 'status', 'activated_at'])
            ->withTimestamps();
    }

    public function tenantModules(): HasMany
    {
        return $this->hasMany(TenantModule::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function barberServices(): HasMany
    {
        return $this->hasMany(BarberService::class);
    }

    public function barbers(): HasMany
    {
        return $this->hasMany(Barber::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function hasActiveModule(string $moduleKey): bool
    {
        return $this->tenantModules()
            ->where('status', TenantModule::STATUS_ACTIVE)
            ->whereHas('module', fn ($q) => $q->where('key', $moduleKey)->where('is_active', true))
            ->exists();
    }

    public function activateModule(Module $module): TenantModule
    {
        return TenantModule::updateOrCreate(
            [
                'tenant_id' => $this->getKey(),
                'module_id' => $module->getKey(),
            ],
            [
                'status' => TenantModule::STATUS_ACTIVE,
                'activated_at' => now(),
            ]
        );
    }

    public function suspendAllModules(): void
    {
        $this->tenantModules()->update([
            'status' => TenantModule::STATUS_SUSPENDED,
        ]);
    }
}
