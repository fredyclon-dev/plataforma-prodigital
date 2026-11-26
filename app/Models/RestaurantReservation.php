<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RestaurantReservation extends Model
{
    use BelongsToTenant, HasFactory;

    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_SEATED = 'seated';
    public const STATUS_COMPLETED = 'completed';

    public const ZONE_INTERIOR = 'interior';
    public const ZONE_TERRAZA = 'terraza';
    public const ZONE_INDIFERENTE = 'indiferente';

    /** @var array<string, string> */
    public const ZONE_PREFERENCES = [
        self::ZONE_INDIFERENTE => 'Indiferente',
        self::ZONE_INTERIOR => 'Interior',
        self::ZONE_TERRAZA => 'Terraza',
    ];

    protected $table = 'restaurant_reservations';

    protected $fillable = [
        'tenant_id',
        'table_id',
        'customer_id',
        'date',
        'time_slot',
        'party_size',
        'zone_preference',
        'status',
        'notes',
        'booking_code',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'party_size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (RestaurantReservation $reservation): void {
            if (empty($reservation->booking_code)) {
                $reservation->booking_code = self::generateUniqueBookingCode();
            }
        });
    }

    public static function generateUniqueBookingCode(): string
    {
        do {
            $code = 'PDR-'.Str::upper(Str::random(6));
        } while (static::withoutGlobalScope('tenant')->where('booking_code', $code)->exists());

        return $code;
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
