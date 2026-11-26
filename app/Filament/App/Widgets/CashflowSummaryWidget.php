<?php

namespace App\Filament\App\Widgets;

use App\Models\Module;
use App\Models\Tenant;
use App\Services\Cashflow\CashflowService;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CashflowSummaryWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Tenant && $tenant->hasActiveModule(Module::KEY_TESORERIA);
    }

    protected function getStats(): array
    {
        $tenant = Filament::getTenant();
        if (! $tenant instanceof Tenant) {
            return [];
        }

        $summary = app(CashflowService::class)->monthlySummary($tenant);
        $monthLabel = now()->format('m/Y');

        return [
            Stat::make('Ingresos ('.$monthLabel.')', number_format($summary['income'], 2, ',', '.').' €')
                ->description('Tesorería operativa del mes')
                ->color('success'),
            Stat::make('Gastos ('.$monthLabel.')', number_format($summary['expense'], 2, ',', '.').' €')
                ->description('Proveedores, alquiler y suministros')
                ->color('danger'),
            Stat::make('Balance neto ('.$monthLabel.')', number_format($summary['net'], 2, ',', '.').' €')
                ->description($summary['count'].' apuntes · Exportable CSV')
                ->color($summary['net'] >= 0 ? 'primary' : 'warning'),
        ];
    }
}
