<?php

namespace App\Filament\App\Widgets;

use App\Models\Appointment;
use App\Models\BarberService;
use App\Models\Customer;
use App\Models\Module;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TenantOverviewWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Tenant) {
            return [];
        }

        if (! $tenant->hasActiveModule(Module::KEY_BARBERIA)) {
            return [
                Stat::make('Módulo Barbería', 'Suspendido o pendiente')
                    ->description('Contacta con soporte o completa la activación de tu suscripción.')
                    ->color('warning'),
                Stat::make('Estado de cuenta', ucfirst($tenant->status))
                    ->description('Enlace público: /b/'.$tenant->slug)
                    ->color($tenant->isActive() ? 'success' : 'danger'),
            ];
        }

        $todayCount = Appointment::whereDate('date', today())
            ->where('status', Appointment::STATUS_CONFIRMED)
            ->count();

        $upcomingCount = Appointment::whereDate('date', '>=', today())
            ->where('status', Appointment::STATUS_CONFIRMED)
            ->count();

        $customersCount = Customer::count();
        $activeServices = BarberService::where('is_active', true)->count();

        return [
            Stat::make('Citas para hoy', (string) $todayCount)
                ->description('Confirmadas en agenda')
                ->color('primary'),
            Stat::make('Próximas citas', (string) $upcomingCount)
                ->description('Pendientes de atender')
                ->color('success'),
            Stat::make('Clientes', (string) $customersCount)
                ->description('Base exclusiva del negocio')
                ->color('gray'),
            Stat::make('Servicios activos', (string) $activeServices)
                ->description('Publicados en /b/'.$tenant->slug)
                ->color('gray'),
        ];
    }
}
