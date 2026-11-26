<?php

namespace App\Policies;

use App\Models\Module;

class PortfolioProjectPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return Module::QUOTES_MODULE_KEYS;
    }
}
