<?php

namespace App\Filament\App\Resources\BarberResource\Pages;

use App\Filament\App\Resources\BarberResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBarbers extends ListRecords
{
    protected static string $resource = BarberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Nuevo barbero'),
        ];
    }
}
