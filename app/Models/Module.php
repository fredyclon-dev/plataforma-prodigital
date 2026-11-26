<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    use HasFactory;

    public const KEY_BARBERIA = 'barberia';
    public const KEY_NAILS = 'nails';
    public const KEY_PISTAS = 'pistas';
    public const KEY_RESTAURANTE = 'restaurante';

    /** @var array<int, string> */
    public const BOOKING_MODULE_KEYS = [
        self::KEY_BARBERIA,
        self::KEY_NAILS,
        self::KEY_PISTAS,
        self::KEY_RESTAURANTE,
    ];

    protected $fillable = [
        'key',
        'name',
        'monthly_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_module')
            ->withPivot(['id', 'status', 'activated_at'])
            ->withTimestamps();
    }

    public function tenantModules(): HasMany
    {
        return $this->hasMany(TenantModule::class);
    }
}
