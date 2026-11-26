<?php

namespace App\Policies;

use App\Models\Module;

class ServicePackagePolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return Module::QUOTES_MODULE_KEYS;
    }
}
