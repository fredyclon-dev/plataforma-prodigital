<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PortfolioProject extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'portfolio_projects';

    protected $fillable = [
        'tenant_id',
        'module_key',
        'title',
        'location',
        'summary',
        'photo_path',
        'completion_days',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'completion_days' => 'integer',
            'is_featured' => 'boolean',
        ];
    }
}
