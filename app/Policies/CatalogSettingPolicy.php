<?php

namespace App\Policies;

use App\Models\Module;

class CatalogSettingPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return Module::CATALOG_MODULE_KEYS;
    }
}
