<?php

namespace App\Filament\Admin\Resources\TenantModuleResource\Pages;

use App\Filament\Admin\Resources\TenantModuleResource;
use App\Models\TenantModule;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTenantModule extends CreateRecord
{
    protected static string $resource = TenantModuleResource::class;

    /**
     * Segunda capa idempotente: evita UniqueConstraintViolationException si se
     * intenta crear un par negocio-módulo ya existente (p. ej. doble envío o concurrencia).
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $status = $data['status'] ?? TenantModule::STATUS_ACTIVE;
        $activatedAt = $data['activated_at'] ?? ($status === TenantModule::STATUS_ACTIVE ? now() : null);

        return TenantModule::updateOrCreate(
            [
                'tenant_id' => $data['tenant_id'],
                'module_id' => $data['module_id'],
            ],
            [
                'status' => $status,
                'activated_at' => $activatedAt,
            ]
        );
    }
}
