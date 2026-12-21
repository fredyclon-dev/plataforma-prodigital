<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CatalogSetting extends Model
{
    use BelongsToTenant, HasFactory;

    public const PAYMENT_EFECTIVO = 'efectivo';
    public const PAYMENT_BIZUM = 'bizum';
    public const PAYMENT_TARJETA_ENTREGA = 'tarjeta_entrega';

    /** @var array<string, string> */
    public const PAYMENT_METHODS = [
        self::PAYMENT_EFECTIVO => 'Efectivo al entregar o recoger',
        self::PAYMENT_BIZUM => 'Bizum al entregar o recoger',
        self::PAYMENT_TARJETA_ENTREGA => 'Tarjeta (datáfono en entrega o tienda)',
    ];

    /** @var array<int, string> */
    public const DEFAULT_DELIVERY_SLOTS = [
        'Mañana (09:30 - 13:30)',
        'Tarde (16:30 - 20:30)',
    ];

    public const DEFAULT_PICKUP_LABEL = 'Recogida en tienda';

    /** @var array<int, string> */
    public const DEFAULT_PAYMENT_METHODS = [
        self::PAYMENT_EFECTIVO,
    ];

    protected $table = 'catalog_settings';

    protected $fillable = [
        'tenant_id',
        'module_key',
        'delivery_enabled',
        'delivery_slots',
        'pickup_enabled',
        'pickup_label',
        'delivery_fee',
        'free_delivery_from',
        'min_order_amount',
        'payment_methods',
    ];

    protected function casts(): array
    {
        return [
            'delivery_enabled' => 'boolean',
            'delivery_slots' => 'array',
            'pickup_enabled' => 'boolean',
            'delivery_fee' => 'decimal:2',
            'free_delivery_from' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'payment_methods' => 'array',
        ];
    }

    /**
     * Resolve tenant-scoped settings for a catalog module, falling back to generic defaults.
     */
    public static function forModule(string $moduleKey): self
    {
        $existing = static::where('module_key', $moduleKey)->first();

        if ($existing instanceof self) {
            return $existing;
        }

        $defaults = new self();
        $defaults->module_key = $moduleKey;
        $defaults->delivery_enabled = true;
        $defaults->delivery_slots = self::DEFAULT_DELIVERY_SLOTS;
        $defaults->pickup_enabled = true;
        $defaults->pickup_label = self::DEFAULT_PICKUP_LABEL;
        $defaults->delivery_fee = null;
        $defaults->free_delivery_from = null;
        $defaults->min_order_amount = null;
        $defaults->payment_methods = self::DEFAULT_PAYMENT_METHODS;

        return $defaults;
    }

    /**
     * @return array<int, string>
     */
    public function effectiveDeliverySlots(): array
    {
        if (! $this->delivery_enabled) {
            return [];
        }

        $slots = collect($this->delivery_slots ?? [])
            ->map(fn ($item) => is_array($item) ? trim((string) ($item['label'] ?? '')) : trim((string) $item))
            ->filter(fn (string $slot) => $slot !== '')
            ->unique()
            ->values()
            ->all();

        return $slots !== [] ? $slots : self::DEFAULT_DELIVERY_SLOTS;
    }

    public function effectivePickupLabel(): string
    {
        $label = trim((string) ($this->pickup_label ?? ''));

        return $label !== '' ? $label : self::DEFAULT_PICKUP_LABEL;
    }

    /**
     * @return array<int, string>
     */
    public function allowedSlots(): array
    {
        $slots = $this->effectiveDeliverySlots();

        if ($this->pickup_enabled) {
            $pickupLabel = $this->effectivePickupLabel();
            if (! in_array($pickupLabel, $slots, true)) {
                $slots[] = $pickupLabel;
            }
        }

        return $slots;
    }

    /**
     * @return array<int, string>
     */
    public function effectivePaymentMethods(): array
    {
        $allowedKeys = array_keys(self::PAYMENT_METHODS);

        $methods = collect($this->payment_methods ?? [])
            ->map(fn ($method) => trim((string) $method))
            ->filter(fn (string $method) => in_array($method, $allowedKeys, true))
            ->unique()
            ->values()
            ->all();

        return $methods !== [] ? $methods : self::DEFAULT_PAYMENT_METHODS;
    }
}
