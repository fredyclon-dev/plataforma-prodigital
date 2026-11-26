<?php

namespace App\Filament\App\Resources\QuoteRequestResource\Pages;

use App\Filament\App\Resources\QuoteRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListQuoteRequests extends ListRecords
{
    protected static string $resource = QuoteRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Nueva solicitud')];
    }
}
