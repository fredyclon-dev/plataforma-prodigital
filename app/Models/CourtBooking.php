<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CourtBooking extends Model
{
    use BelongsToTenant, HasFactory;

    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    protected $table = 'court_bookings';

    protected $fillable = [
        'tenant_id',
        'court_id',
        'customer_id',
        'date',
        'start_time',
        'end_time',
        'total_price',
        'status',
        'booking_code',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CourtBooking $booking): void {
            if (empty($booking->booking_code)) {
                $booking->booking_code = self::generateUniqueBookingCode();
            }
        });
    }

    public static function generateUniqueBookingCode(): string
    {
        do {
            $code = 'PDP-'.Str::upper(Str::random(6));
        } while (static::withoutGlobalScope('tenant')->where('booking_code', $code)->exists());

        return $code;
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(SportsCourt::class, 'court_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
