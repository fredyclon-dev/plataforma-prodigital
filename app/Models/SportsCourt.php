<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SportsCourt extends Model
{
    use BelongsToTenant, HasFactory;

    public const SPORT_PADEL = 'padel';
    public const SPORT_FUTBOL_7 = 'futbol_7';
    public const SPORT_FUTBOL_5 = 'futbol_5';

    /** @var array<string, string> */
    public const SPORT_TYPES = [
        self::SPORT_PADEL => 'Pádel',
        self::SPORT_FUTBOL_7 => 'Fútbol 7',
        self::SPORT_FUTBOL_5 => 'Fútbol 5',
    ];

    protected $table = 'sports_courts';

    protected $fillable = [
        'tenant_id',
        'name',
        'sport_type',
        'surface',
        'photo_path',
        'hourly_rate',
        'is_covered',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'hourly_rate' => 'decimal:2',
            'is_covered' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(CourtBooking::class, 'court_id');
    }
}
