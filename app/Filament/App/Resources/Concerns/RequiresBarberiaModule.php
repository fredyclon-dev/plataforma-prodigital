<?php

namespace App\Filament\App\Resources\Concerns;

use App\Models\Module;
use App\Models\Tenant;
use Filament\Facades\Filament;

trait RequiresBarberiaModule
{
    protected static function hasActiveBarberiaModule(): bool
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Tenant && $tenant->hasActiveModule(Module::KEY_BARBERIA);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::hasActiveBarberiaModule();
    }

    public static function canAccess(): bool
    {
        return static::hasActiveBarberiaModule() && parent::canAccess();
    }
}
