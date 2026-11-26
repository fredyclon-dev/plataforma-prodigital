<?php

namespace App\Filament\App\Resources\NailServiceResource\Pages;

use App\Filament\App\Resources\NailServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListNailServices extends ListRecords
{
    protected static string $resource = NailServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Nuevo tratamiento')];
    }
}
