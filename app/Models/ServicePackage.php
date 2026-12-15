<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServicePackage extends Model
{
    use BelongsToTenant, HasFactory;

    public const UNIT_M2 = 'm2';
    public const UNIT_HORA = 'hora';
    public const UNIT_VIVIENDA = 'vivienda';
    public const UNIT_PROYECTO = 'proyecto';

    /** @var array<string, string> */
    public const UNIT_TYPES = [
        self::UNIT_M2 => 'Por m²',
        self::UNIT_HORA => 'Por hora',
        self::UNIT_VIVIENDA => 'Por vivienda',
        self::UNIT_PROYECTO => 'Por proyecto',
    ];

    protected $table = 'service_packages';

    protected $fillable = [
        'tenant_id',
        'module_key',
        'name',
        'unit_type',
        'base_price',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function estimateTotal(float $quantity): float
    {
        $qty = max(1.0, $quantity);

        return in_array($this->unit_type, [self::UNIT_M2, self::UNIT_HORA], true)
            ? round((float) $this->base_price * $qty, 2)
            : round((float) $this->base_price, 2);
    }
}
