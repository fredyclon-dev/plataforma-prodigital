<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class QuoteRequest extends Model
{
    use BelongsToTenant, HasFactory;

    public const STATUS_NEW = 'new';
    public const STATUS_CONTACTED = 'contacted';
    public const STATUS_QUOTED = 'quoted';
    public const STATUS_WON = 'won';
    public const STATUS_LOST = 'lost';

    /** @var array<string, string> */
    public const STATUSES = [
        self::STATUS_NEW => 'Nueva',
        self::STATUS_CONTACTED => 'Contactada',
        self::STATUS_QUOTED => 'Presupuestada',
        self::STATUS_WON => 'Aceptada',
        self::STATUS_LOST => 'Descartada',
    ];

    protected $table = 'quote_requests';

    protected $fillable = [
        'tenant_id',
        'module_key',
        'customer_id',
        'quote_code',
        'service_type',
        'estimated_area_or_hours',
        'location_zone',
        'preferred_date',
        'estimated_budget',
        'status',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'estimated_area_or_hours' => 'decimal:2',
            'preferred_date' => 'date',
            'estimated_budget' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (QuoteRequest $quote): void {
            if (empty($quote->quote_code)) {
                $prefix = $quote->module_key === Module::KEY_LIMPIEZA ? 'PDLM-' : 'PDRF-';
                $quote->quote_code = self::generateUniqueQuoteCode($prefix);
            }
        });
    }

    public static function generateUniqueQuoteCode(string $prefix = 'PDRF-'): string
    {
        do {
            $code = $prefix.Str::upper(Str::random(6));
        } while (static::withoutGlobalScope('tenant')->where('quote_code', $code)->exists());

        return $code;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
