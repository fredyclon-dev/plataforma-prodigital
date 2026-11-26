<?php

namespace App\Filament\App\Resources\BarberResource\Pages;

use App\Filament\App\Resources\BarberResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBarber extends EditRecord
{
    protected static string $resource = BarberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
