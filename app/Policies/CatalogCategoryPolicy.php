<?php

namespace App\Policies;

use App\Models\Module;

class CatalogCategoryPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return Module::CATALOG_MODULE_KEYS;
    }
}
