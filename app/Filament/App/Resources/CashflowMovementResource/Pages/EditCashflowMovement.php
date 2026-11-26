<?php

namespace App\Filament\App\Resources\CashflowMovementResource\Pages;

use App\Filament\App\Resources\CashflowMovementResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCashflowMovement extends EditRecord
{
    protected static string $resource = CashflowMovementResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
