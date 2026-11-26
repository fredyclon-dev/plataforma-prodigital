<?php

namespace App\Policies;

use App\Models\Module;

class CustomerPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return Module::BOOKING_MODULE_KEYS;
    }
}
