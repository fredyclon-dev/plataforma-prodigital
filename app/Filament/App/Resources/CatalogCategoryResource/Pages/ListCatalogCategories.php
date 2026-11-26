<?php

namespace App\Filament\App\Resources\CatalogCategoryResource\Pages;

use App\Filament\App\Resources\CatalogCategoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCatalogCategories extends ListRecords
{
    protected static string $resource = CatalogCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Nueva categoría')];
    }
}
