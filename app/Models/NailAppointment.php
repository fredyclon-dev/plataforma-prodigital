<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class NailAppointment extends Model
{
    use BelongsToTenant, HasFactory;

    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    protected $table = 'nail_appointments';

    protected $fillable = [
        'tenant_id',
        'specialist_id',
        'service_id',
        'customer_id',
        'date',
        'start_time',
        'end_time',
        'status',
        'notes',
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
        static::creating(function (NailAppointment $appointment): void {
            if (empty($appointment->booking_code)) {
                $appointment->booking_code = self::generateUniqueBookingCode();
            }
        });
    }

    public static function generateUniqueBookingCode(): string
    {
        do {
            $code = 'PDN-'.Str::upper(Str::random(6));
        } while (static::withoutGlobalScope('tenant')->where('booking_code', $code)->exists());

        return $code;
    }

    public function specialist(): BelongsTo
    {
        return $this->belongsTo(NailSpecialist::class, 'specialist_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(NailService::class, 'service_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
