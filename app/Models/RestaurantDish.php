<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantDish extends Model
{
    use BelongsToTenant, HasFactory;

    /** @var array<string, string> */
    public const ALLERGENS = [
        'gluten' => 'Gluten',
        'crustaceos' => 'Crustáceos',
        'huevo' => 'Huevo',
        'pescado' => 'Pescado',
        'cacahuetes' => 'Cacahuetes',
        'soja' => 'Soja',
        'lacteos' => 'Lácteos',
        'frutos_secos' => 'Frutos secos',
        'apio' => 'Apio',
        'mostaza' => 'Mostaza',
        'sesamo' => 'Sésamo',
        'sulfitos' => 'Sulfitos',
        'moluscos' => 'Moluscos',
    ];

    protected $table = 'restaurant_dishes';

    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'description',
        'photo_path',
        'price',
        'allergens',
        'is_vegetarian',
        'is_gluten_free',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'allergens' => 'array',
            'is_vegetarian' => 'boolean',
            'is_gluten_free' => 'boolean',
            'is_available' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RestaurantCategory::class, 'category_id');
    }
}
