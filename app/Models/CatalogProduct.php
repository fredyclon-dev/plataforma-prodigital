<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogProduct extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'catalog_products';

    protected $fillable = [
        'tenant_id',
        'module_key',
        'category_id',
        'name',
        'sku',
        'description',
        'photo_path',
        'unit_label',
        'price',
        'promo_price',
        'is_weekly_offer',
        'stock_qty',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'promo_price' => 'decimal:2',
            'is_weekly_offer' => 'boolean',
            'stock_qty' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CatalogCategory::class, 'category_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(CatalogOrderItem::class, 'product_id');
    }

    public function effectivePrice(): float
    {
        if ($this->promo_price !== null && (float) $this->promo_price > 0 && (float) $this->promo_price < (float) $this->price) {
            return (float) $this->promo_price;
        }

        return (float) $this->price;
    }
}
