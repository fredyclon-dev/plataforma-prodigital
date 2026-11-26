<?php

namespace App\Filament\App\Resources\BarberServiceResource\Pages;

use App\Filament\App\Resources\BarberServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBarberService extends EditRecord
{
    protected static string $resource = BarberServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
