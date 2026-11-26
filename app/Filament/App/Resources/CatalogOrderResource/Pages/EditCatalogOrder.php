<?php

namespace App\Filament\App\Resources\CatalogOrderResource\Pages;

use App\Filament\App\Resources\CatalogOrderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCatalogOrder extends EditRecord
{
    protected static string $resource = CatalogOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
