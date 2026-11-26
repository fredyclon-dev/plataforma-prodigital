<?php

namespace App\Policies;

use App\Models\Module;

class CatalogOrderPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return Module::CATALOG_MODULE_KEYS;
    }
}
