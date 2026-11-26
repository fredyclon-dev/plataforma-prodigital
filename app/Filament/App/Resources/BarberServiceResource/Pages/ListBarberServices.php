<?php

namespace App\Filament\App\Resources\BarberServiceResource\Pages;

use App\Filament\App\Resources\BarberServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBarberServices extends ListRecords
{
    protected static string $resource = BarberServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Nuevo servicio'),
        ];
    }
}
