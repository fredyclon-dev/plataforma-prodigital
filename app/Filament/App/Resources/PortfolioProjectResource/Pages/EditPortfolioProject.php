<?php

namespace App\Filament\App\Resources\PortfolioProjectResource\Pages;

use App\Filament\App\Resources\PortfolioProjectResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPortfolioProject extends EditRecord
{
    protected static string $resource = PortfolioProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
