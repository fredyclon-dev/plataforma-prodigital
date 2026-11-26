<?php

namespace App\Policies;

use App\Models\Module;

class NailAppointmentPolicy extends BaseModulePolicy
{
    protected function allowedModuleKeys(): array
    {
        return [Module::KEY_NAILS];
    }
}
