<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CatalogOrder extends Model
{
    use BelongsToTenant, HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';

    public const FULFILMENT_DELIVERY = 'delivery';
    public const FULFILMENT_PICKUP = 'pickup';

    /** @var array<string, string> */
    public const FULFILMENTS = [
        self::FULFILMENT_DELIVERY => 'Reparto a domicilio',
        self::FULFILMENT_PICKUP => 'Recogida en tienda',
    ];

    /** @var array<string, string> */
    public const STATUSES = [
        self::STATUS_PENDING => 'Pendiente',
        self::STATUS_CONFIRMED => 'Confirmado',
        self::STATUS_PREPARING => 'Preparando',
        self::STATUS_DELIVERED => 'Entregado',
        self::STATUS_CANCELLED => 'Cancelado',
    ];

    protected $table = 'catalog_orders';

    protected $fillable = [
        'tenant_id',
        'module_key',
        'customer_id',
        'order_code',
        'fulfilment',
        'delivery_zone',
        'delivery_slot',
        'subtotal',
        'delivery_fee',
        'total',
        'payment_method',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CatalogOrder $order): void {
            if (empty($order->order_code)) {
                $prefix = $order->module_key === Module::KEY_DISTRIBUIDORA ? 'PDD-' : 'PDL-';
                $order->order_code = self::generateUniqueOrderCode($prefix);
            }
        });
    }

    public static function generateUniqueOrderCode(string $prefix = 'PDL-'): string
    {
        do {
            $code = $prefix.Str::upper(Str::random(6));
        } while (static::withoutGlobalScope('tenant')->where('order_code', $code)->exists());

        return $code;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CatalogOrderItem::class, 'order_id');
    }

    public function fulfilmentLabel(): string
    {
        return self::FULFILMENTS[$this->fulfilment ?? self::FULFILMENT_DELIVERY] ?? 'Reparto a domicilio';
    }

    public function paymentMethodLabel(): string
    {
        if (! $this->payment_method) {
            return CatalogSetting::PAYMENT_METHODS[CatalogSetting::PAYMENT_EFECTIVO];
        }

        return CatalogSetting::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method;
    }
}
