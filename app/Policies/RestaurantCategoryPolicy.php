<?php

namespace App\Policies;

use App\Models\Module;

class RestaurantCategoryPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return [Module::KEY_RESTAURANTE];
    }
}
