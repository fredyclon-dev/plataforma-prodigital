<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NailService extends Model
{
    use BelongsToTenant, HasFactory;

    public const CATEGORY_MANICURA = 'manicura';
    public const CATEGORY_PEDICURA = 'pedicura';
    public const CATEGORY_ACRILICO = 'acrilico';
    public const CATEGORY_NAIL_ART = 'nail_art';

    /** @var array<string, string> */
    public const CATEGORIES = [
        self::CATEGORY_MANICURA => 'Manicura',
        self::CATEGORY_PEDICURA => 'Pedicura',
        self::CATEGORY_ACRILICO => 'Acrílico y Gel',
        self::CATEGORY_NAIL_ART => 'Nail Art',
    ];

    protected $table = 'nail_services';

    protected $fillable = [
        'tenant_id',
        'name',
        'category',
        'duration_minutes',
        'price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(NailAppointment::class, 'service_id');
    }
}
