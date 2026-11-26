<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantTable extends Model
{
    use BelongsToTenant, HasFactory;

    public const ZONE_INTERIOR = 'interior';
    public const ZONE_TERRAZA = 'terraza';

    /** @var array<string, string> */
    public const ZONES = [
        self::ZONE_INTERIOR => 'Interior',
        self::ZONE_TERRAZA => 'Terraza',
    ];

    protected $table = 'restaurant_tables';

    protected $fillable = [
        'tenant_id',
        'name',
        'capacity',
        'zone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(RestaurantReservation::class, 'table_id');
    }
}
