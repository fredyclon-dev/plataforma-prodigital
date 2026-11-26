<?php

namespace App\Policies;

use App\Models\Module;

class NailSpecialistPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return [Module::KEY_NAILS];
    }
}
