<?php

namespace App\Filament\App\Resources\NailServiceResource\Pages;

use App\Filament\App\Resources\NailServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditNailService extends EditRecord
{
    protected static string $resource = NailServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
