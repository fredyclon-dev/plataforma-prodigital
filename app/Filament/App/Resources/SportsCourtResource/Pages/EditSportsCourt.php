<?php

namespace App\Filament\App\Resources\SportsCourtResource\Pages;

use App\Filament\App\Resources\SportsCourtResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSportsCourt extends EditRecord
{
    protected static string $resource = SportsCourtResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
