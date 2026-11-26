<?php

namespace App\Filament\App\Resources\CatalogProductResource\Pages;

use App\Filament\App\Resources\CatalogProductResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCatalogProducts extends ListRecords
{
    protected static string $resource = CatalogProductResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Nuevo producto')];
    }
}
