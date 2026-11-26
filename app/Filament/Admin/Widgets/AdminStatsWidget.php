<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Contract;
use App\Models\Tenant;
use App\Models\TenantModule;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $activeTenants = Tenant::where('status', Tenant::STATUS_ACTIVE)->count();
        $pendingTenants = Tenant::where('status', Tenant::STATUS_PENDING)->count();
        $activeModules = TenantModule::where('status', TenantModule::STATUS_ACTIVE)->count();
        $signedContracts = Contract::where('status', Contract::STATUS_SIGNED)->count();

        return [
            Stat::make('Negocios activos', (string) $activeTenants)
                ->description('Operando en plataforma')
                ->color('success'),
            Stat::make('Altas pendientes', (string) $pendingTenants)
                ->description('En proceso de onboarding')
                ->color($pendingTenants > 0 ? 'warning' : 'gray'),
            Stat::make('Módulos activos', (string) $activeModules)
                ->description('Suscripciones habilitadas')
                ->color('primary'),
            Stat::make('Contratos firmados', (string) $signedContracts)
                ->description('Firma electrónica eIDAS')
                ->color('gray'),
        ];
    }
}
