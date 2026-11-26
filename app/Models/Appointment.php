<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Appointment extends Model
{
    use BelongsToTenant, HasFactory;

    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'tenant_id',
        'barber_id',
        'service_id',
        'customer_id',
        'date',
        'start_time',
        'end_time',
        'status',
        'booking_code',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Appointment $appointment): void {
            if (empty($appointment->booking_code)) {
                $appointment->booking_code = self::generateUniqueBookingCode();
            }
        });
    }

    public static function generateUniqueBookingCode(): string
    {
        do {
            $code = 'PD-'.Str::upper(Str::random(6));
        } while (static::withoutGlobalScope('tenant')->where('booking_code', $code)->exists());

        return $code;
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(BarberService::class, 'service_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
