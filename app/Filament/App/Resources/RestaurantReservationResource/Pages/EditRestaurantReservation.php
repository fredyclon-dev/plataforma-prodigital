<?php

namespace App\Filament\App\Resources\RestaurantReservationResource\Pages;

use App\Filament\App\Resources\RestaurantReservationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRestaurantReservation extends EditRecord
{
    protected static string $resource = RestaurantReservationResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
