<?php

namespace App\Filament\App\Resources\NailSpecialistResource\Pages;

use App\Filament\App\Resources\NailSpecialistResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditNailSpecialist extends EditRecord
{
    protected static string $resource = NailSpecialistResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
