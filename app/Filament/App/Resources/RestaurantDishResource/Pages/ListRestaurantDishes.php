<?php

namespace App\Filament\App\Resources\RestaurantDishResource\Pages;

use App\Filament\App\Resources\RestaurantDishResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRestaurantDishes extends ListRecords
{
    protected static string $resource = RestaurantDishResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Nuevo plato')];
    }
}
