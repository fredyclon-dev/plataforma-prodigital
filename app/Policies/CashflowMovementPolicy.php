<?php

namespace App\Policies;

use App\Models\Module;

class CashflowMovementPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return [Module::KEY_TESORERIA];
    }
}
