<?php

namespace App\Filament\App\Widgets;

use App\Models\Appointment;
use App\Models\BarberService;
use App\Models\CatalogOrder;
use App\Models\CatalogProduct;
use App\Models\CourtBooking;
use App\Models\Customer;
use App\Models\Module;
use App\Models\NailAppointment;
use App\Models\NailService;
use App\Models\QuoteRequest;
use App\Models\RestaurantDish;
use App\Models\RestaurantReservation;
use App\Models\SportsCourt;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TenantOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Tenant) {
            return [];
        }

        if (! $tenant->hasAnyActiveModule(Module::CUSTOMER_MODULE_KEYS)) {
            return [
                Stat::make('Módulos de negocio', 'Suspendido o pendiente')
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

        if ($tenant->hasAnyActiveModule(Module::CATALOG_MODULE_KEYS)) {
            $pendingOrders = CatalogOrder::whereIn('status', [CatalogOrder::STATUS_PENDING, CatalogOrder::STATUS_CONFIRMED, CatalogOrder::STATUS_PREPARING])->count();
            $activeProducts = CatalogProduct::where('is_active', true)->count();

            $stats[] = Stat::make('Pedidos en curso', (string) $pendingOrders)
                ->description('Pendientes de preparación o entrega')
                ->color('primary');
            $stats[] = Stat::make('Productos activos', (string) $activeProducts)
                ->description('Publicados en catálogo web')
                ->color('gray');
        }

        if ($tenant->hasAnyActiveModule(Module::QUOTES_MODULE_KEYS)) {
            $newQuotes = QuoteRequest::whereIn('status', [QuoteRequest::STATUS_NEW, QuoteRequest::STATUS_CONTACTED])->count();
            $wonQuotes = QuoteRequest::where('status', QuoteRequest::STATUS_WON)->count();

            $stats[] = Stat::make('Presupuestos abiertos', (string) $newQuotes)
                ->description('Leads pendientes de cierre')
                ->color('primary');
            $stats[] = Stat::make('Trabajos aceptados', (string) $wonQuotes)
                ->description('Solicitudes convertidas')
                ->color('success');
        }

        $stats[] = Stat::make('Clientes', (string) Customer::count())
            ->description('Base exclusiva del negocio')
            ->color('gray');

        return $stats;
    }
}
