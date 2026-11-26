<?php

namespace App\Policies;

use App\Models\Module;

class SportsCourtPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return [Module::KEY_PISTAS];
    }
}
