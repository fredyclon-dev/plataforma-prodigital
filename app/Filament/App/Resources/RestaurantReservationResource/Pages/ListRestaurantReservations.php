<?php

namespace App\Filament\App\Resources\RestaurantReservationResource\Pages;

use App\Filament\App\Resources\RestaurantReservationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRestaurantReservations extends ListRecords
{
    protected static string $resource = RestaurantReservationResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Nueva reserva')];
    }
}
