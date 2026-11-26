<?php

namespace App\Filament\App\Resources\SportsCourtResource\Pages;

use App\Filament\App\Resources\SportsCourtResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSportsCourts extends ListRecords
{
    protected static string $resource = SportsCourtResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Nueva pista')];
    }
}
