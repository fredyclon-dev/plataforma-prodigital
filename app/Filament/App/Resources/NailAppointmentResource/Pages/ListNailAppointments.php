<?php

namespace App\Filament\App\Resources\NailAppointmentResource\Pages;

use App\Filament\App\Resources\NailAppointmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListNailAppointments extends ListRecords
{
    protected static string $resource = NailAppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Nueva cita')];
    }
}
