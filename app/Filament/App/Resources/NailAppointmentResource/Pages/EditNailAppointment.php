<?php

namespace App\Filament\App\Resources\NailAppointmentResource\Pages;

use App\Filament\App\Resources\NailAppointmentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditNailAppointment extends EditRecord
{
    protected static string $resource = NailAppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
