<?php

namespace App\Policies;

use App\Models\Module;

class CourtBookingPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return [Module::KEY_PISTAS];
    }
}
