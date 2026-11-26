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
    public const KEY_LATINOS = 'latinos';
    public const KEY_DISTRIBUIDORA = 'distribuidora';
    public const KEY_REFORMAS = 'reformas';
    public const KEY_LIMPIEZA = 'limpieza';
    public const KEY_TESORERIA = 'tesoreria';

    /** @var array<int, string> */
    public const BOOKING_MODULE_KEYS = [
        self::KEY_BARBERIA,
        self::KEY_NAILS,
        self::KEY_PISTAS,
        self::KEY_RESTAURANTE,
    ];

    /** @var array<int, string> */
    public const CATALOG_MODULE_KEYS = [
        self::KEY_LATINOS,
        self::KEY_DISTRIBUIDORA,
    ];

    /** @var array<int, string> */
    public const QUOTES_MODULE_KEYS = [
        self::KEY_REFORMAS,
        self::KEY_LIMPIEZA,
    ];

    /** @var array<int, string> */
    public const CUSTOMER_MODULE_KEYS = [
        self::KEY_BARBERIA,
        self::KEY_NAILS,
        self::KEY_PISTAS,
        self::KEY_RESTAURANTE,
        self::KEY_LATINOS,
        self::KEY_DISTRIBUIDORA,
        self::KEY_REFORMAS,
        self::KEY_LIMPIEZA,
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
