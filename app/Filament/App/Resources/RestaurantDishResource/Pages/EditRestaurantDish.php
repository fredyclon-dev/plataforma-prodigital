<?php

namespace App\Filament\App\Resources\RestaurantDishResource\Pages;

use App\Filament\App\Resources\RestaurantDishResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRestaurantDish extends EditRecord
{
    protected static string $resource = RestaurantDishResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
