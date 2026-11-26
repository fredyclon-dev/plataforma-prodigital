<?php

namespace App\Policies;

use App\Models\Module;

class RestaurantDishPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return [Module::KEY_RESTAURANTE];
    }
}
