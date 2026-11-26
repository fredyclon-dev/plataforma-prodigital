<?php

namespace App\Filament\App\Resources\CourtBookingResource\Pages;

use App\Filament\App\Resources\CourtBookingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCourtBookings extends ListRecords
{
    protected static string $resource = CourtBookingResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Nueva reserva')];
    }
}
