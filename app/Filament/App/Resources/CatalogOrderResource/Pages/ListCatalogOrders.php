<?php

namespace App\Filament\App\Resources\CatalogOrderResource\Pages;

use App\Filament\App\Resources\CatalogOrderResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCatalogOrders extends ListRecords
{
    protected static string $resource = CatalogOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Nuevo pedido')];
    }
}
