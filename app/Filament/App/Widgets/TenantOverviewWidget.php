<?php

namespace App\Filament\App\Widgets;

use App\Models\Appointment;
use App\Models\BarberService;
use App\Models\CourtBooking;
use App\Models\Customer;
use App\Models\Module;
use App\Models\NailAppointment;
use App\Models\NailService;
use App\Models\RestaurantDish;
use App\Models\RestaurantReservation;
use App\Models\SportsCourt;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TenantOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Tenant) {
            return [];
        }

        if (! $tenant->hasAnyActiveModule(Module::BOOKING_MODULE_KEYS)) {
            return [
                Stat::make('Módulos de agenda', 'Suspendido o pendiente')
                    ->description('Contacta con soporte o completa la activación de tu suscripción.')
                    ->color('warning'),
                Stat::make('Estado de cuenta', ucfirst($tenant->status))
                    ->description('Enlace público: '.$tenant->primaryPublicUrl())
                    ->color($tenant->isActive() ? 'success' : 'danger'),
            ];
        }

        $stats = [];

        if ($tenant->hasActiveModule(Module::KEY_BARBERIA)) {
            $todayCount = Appointment::whereDate('date', today())
                ->where('status', Appointment::STATUS_CONFIRMED)
                ->count();
            $upcomingCount = Appointment::whereDate('date', '>=', today())
                ->where('status', Appointment::STATUS_CONFIRMED)
                ->count();
            $activeServices = BarberService::where('is_active', true)->count();

            $stats[] = Stat::make('Citas barbería hoy', (string) $todayCount)
                ->description('Confirmadas en agenda')
                ->color('primary');
            $stats[] = Stat::make('Próximas citas', (string) $upcomingCount)
                ->description('Servicios activos: '.$activeServices)
                ->color('success');
        }

        if ($tenant->hasActiveModule(Module::KEY_NAILS)) {
            $todayNails = NailAppointment::whereDate('date', today())
                ->where('status', NailAppointment::STATUS_CONFIRMED)
                ->count();
            $upcomingNails = NailAppointment::whereDate('date', '>=', today())
                ->where('status', NailAppointment::STATUS_CONFIRMED)
                ->count();
            $activeTreatments = NailService::where('is_active', true)->count();

            $stats[] = Stat::make('Citas estética hoy', (string) $todayNails)
                ->description('Próximas confirmadas: '.$upcomingNails)
                ->color('primary');
            $stats[] = Stat::make('Tratamientos activos', (string) $activeTreatments)
                ->description('Publicados en /n/'.$tenant->slug)
                ->color('gray');
        }

        if ($tenant->hasActiveModule(Module::KEY_PISTAS)) {
            $todayCourts = CourtBooking::whereDate('date', today())
                ->where('status', CourtBooking::STATUS_CONFIRMED)
                ->count();
            $upcomingCourts = CourtBooking::whereDate('date', '>=', today())
                ->where('status', CourtBooking::STATUS_CONFIRMED)
                ->count();
            $activeCourts = SportsCourt::where('is_active', true)->count();

            $stats[] = Stat::make('Reservas pistas hoy', (string) $todayCourts)
                ->description('Próximas reservas: '.$upcomingCourts)
                ->color('primary');
            $stats[] = Stat::make('Pistas operativas', (string) $activeCourts)
                ->description('Publicadas en /p/'.$tenant->slug)
                ->color('gray');
        }

        if ($tenant->hasActiveModule(Module::KEY_RESTAURANTE)) {
            $todayTables = RestaurantReservation::whereDate('date', today())
                ->whereIn('status', [RestaurantReservation::STATUS_CONFIRMED, RestaurantReservation::STATUS_SEATED])
                ->count();
            $upcomingTables = RestaurantReservation::whereDate('date', '>=', today())
                ->where('status', RestaurantReservation::STATUS_CONFIRMED)
                ->count();
            $availableDishes = RestaurantDish::where('is_available', true)->count();

            $stats[] = Stat::make('Reservas mesa hoy', (string) $todayTables)
                ->description('Próximas confirmadas: '.$upcomingTables)
                ->color('primary');
            $stats[] = Stat::make('Platos en carta QR', (string) $availableDishes)
                ->description('Publicados en /r/'.$tenant->slug)
                ->color('gray');
        }

        $stats[] = Stat::make('Clientes', (string) Customer::count())
            ->description('Base exclusiva del negocio')
            ->color('gray');

        return $stats;
    }
}
