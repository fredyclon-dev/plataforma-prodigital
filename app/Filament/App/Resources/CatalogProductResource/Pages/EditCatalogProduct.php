<?php

namespace App\Filament\App\Resources\CatalogProductResource\Pages;

use App\Filament\App\Resources\CatalogProductResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCatalogProduct extends EditRecord
{
    protected static string $resource = CatalogProductResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
