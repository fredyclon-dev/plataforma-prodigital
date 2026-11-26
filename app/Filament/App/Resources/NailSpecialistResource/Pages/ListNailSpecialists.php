<?php

namespace App\Filament\App\Resources\NailSpecialistResource\Pages;

use App\Filament\App\Resources\NailSpecialistResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListNailSpecialists extends ListRecords
{
    protected static string $resource = NailSpecialistResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Nueva especialista')];
    }
}
