<?php

namespace App\Filament\App\Resources\RestaurantTableResource\Pages;

use App\Filament\App\Resources\RestaurantTableResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRestaurantTable extends EditRecord
{
    protected static string $resource = RestaurantTableResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
