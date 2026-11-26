<?php

namespace App\Filament\App\Resources\CashflowMovementResource\Pages;

use App\Filament\App\Resources\CashflowMovementResource;
use App\Models\Tenant;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;

class ListCashflowMovements extends ListRecords
{
    protected static string $resource = CashflowMovementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export_csv')
                ->label('Exportar CSV (Gestoría)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->url(function (): string {
                    $tenant = Filament::getTenant();

                    return $tenant instanceof Tenant
                        ? route('app.tesoreria.export', ['tenant' => $tenant->slug])
                        : '#';
                }),
            Actions\CreateAction::make()->label('Nuevo movimiento'),
        ];
    }
}
