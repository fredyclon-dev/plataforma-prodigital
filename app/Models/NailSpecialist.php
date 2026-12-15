<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NailSpecialist extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'nail_specialists';

    protected $fillable = [
        'tenant_id',
        'name',
        'specialty',
        'photo_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(NailAppointment::class, 'specialist_id');
    }
}
