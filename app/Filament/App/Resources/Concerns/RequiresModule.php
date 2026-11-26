<?php

namespace App\Filament\App\Resources\Concerns;

use App\Models\Tenant;
use Filament\Facades\Filament;

trait RequiresModule
{
    /**
     * @return array<int, string>
     */
    abstract protected static function requiredModuleKeys(): array;

    protected static function hasRequiredModule(): bool
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Tenant && $tenant->hasAnyActiveModule(static::requiredModuleKeys());
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::hasRequiredModule();
    }

    public static function canAccess(): bool
    {
        return static::hasRequiredModule() && parent::canAccess();
    }
}
