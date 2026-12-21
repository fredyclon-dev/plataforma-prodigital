<?php

use App\Http\Controllers\CalendarFeedController;
use App\Http\Controllers\CashflowExportController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\PublicCatalogController;
use App\Http\Controllers\PublicCourtController;
use App\Http\Controllers\PublicNailsController;
use App\Http\Controllers\PublicQuoteController;
use App\Http\Controllers\PublicRestaurantController;
use App\Http\Controllers\SalesAuthController;
use App\Http\Controllers\SalesCatalogController;
use App\Models\Module;
use App\Models\Tenant;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $demoTenants = Schema::hasTable('tenants')
        ? Tenant::where('status', Tenant::STATUS_ACTIVE)->orderBy('name')->limit(10)->get()
        : collect();

    return view('welcome', [
        'demoTenants' => $demoTenants,
    ]);
})->name('home');

// Onboarding autoservicio (/registro)
Route::prefix('registro')->group(function () {
    Route::get('/', [OnboardingController::class, 'create'])->name('onboarding.create');
    Route::post('/', [OnboardingController::class, 'store'])
        ->middleware('throttle:onboarding-register')
        ->name('onboarding.store');

    Route::middleware('auth')->group(function () {
        Route::get('/{tenant:slug}/contrato', [OnboardingController::class, 'showContract'])
            ->name('onboarding.contract.show');
        Route::post('/{tenant:slug}/contrato/firmar', [OnboardingController::class, 'signContract'])
            ->name('onboarding.contract.sign');

        Route::get('/{tenant:slug}/pago', [OnboardingController::class, 'showBilling'])
            ->name('onboarding.billing.show');
        Route::post('/{tenant:slug}/pago/checkout', [OnboardingController::class, 'createCheckout'])
            ->name('onboarding.billing.checkout');

        Route::get('/{tenant:slug}/pago/sandbox', [OnboardingController::class, 'showSandboxCheckout'])
            ->name('onboarding.billing.sandbox');
        Route::post('/{tenant:slug}/pago/sandbox/simular', [OnboardingController::class, 'simulateSandboxWebhook'])
            ->name('onboarding.billing.sandbox.simulate');
    });
});

// Web pública Barbería (/b/{tenant:slug})
Route::prefix('b/{tenant:slug}')
    ->middleware('tenant.public')
    ->group(function () {
        Route::get('/', [PublicBookingController::class, 'show'])
            ->name('public.booking.show');
        Route::get('/slots', [PublicBookingController::class, 'slots'])
            ->name('public.booking.slots');
        Route::post('/reservar', [PublicBookingController::class, 'store'])
            ->name('public.booking.store');
        Route::get('/reserva/{bookingCode}', [PublicBookingController::class, 'confirmation'])
            ->name('public.booking.confirmation');
    });

// Web pública Uñas y Estética (/n/{tenant:slug})
Route::prefix('n/{tenant:slug}')
    ->middleware('tenant.public')
    ->group(function () {
        Route::get('/', [PublicNailsController::class, 'show'])
            ->name('public.nails.show');
        Route::get('/slots', [PublicNailsController::class, 'slots'])
            ->name('public.nails.slots');
        Route::post('/reservar', [PublicNailsController::class, 'store'])
            ->name('public.nails.store');
        Route::get('/reserva/{bookingCode}', [PublicNailsController::class, 'confirmation'])
            ->name('public.nails.confirmation');
    });

// Web pública Pistas Deportivas (/p/{tenant:slug})
Route::prefix('p/{tenant:slug}')
    ->middleware('tenant.public')
    ->group(function () {
        Route::get('/', [PublicCourtController::class, 'show'])
            ->name('public.pistas.show');
        Route::get('/slots', [PublicCourtController::class, 'slots'])
            ->name('public.pistas.slots');
        Route::post('/reservar', [PublicCourtController::class, 'store'])
            ->name('public.pistas.store');
        Route::get('/reserva/{bookingCode}', [PublicCourtController::class, 'confirmation'])
            ->name('public.pistas.confirmation');
    });

// Web pública Restaurante y Carta QR (/r/{tenant:slug})
Route::prefix('r/{tenant:slug}')
    ->middleware('tenant.public')
    ->group(function () {
        Route::get('/', [PublicRestaurantController::class, 'show'])
            ->name('public.restaurante.show');
        Route::get('/slots', [PublicRestaurantController::class, 'slots'])
            ->name('public.restaurante.slots');
        Route::post('/reservar', [PublicRestaurantController::class, 'store'])
            ->name('public.restaurante.store');
        Route::get('/reserva/{bookingCode}', [PublicRestaurantController::class, 'confirmation'])
            ->name('public.restaurante.confirmation');
    });

// Feed iCalendar (.ics) privado por token y descarga individual de evento para cliente
Route::get('/calendar/{tenant:slug}/{calendar_token}.ics', [CalendarFeedController::class, 'feed'])
    ->where('calendar_token', '[A-Za-z0-9_-]+')
    ->name('calendar.feed');

Route::get('/calendar/{tenant:slug}/evento/{module}/{bookingCode}.ics', [CalendarFeedController::class, 'downloadEvent'])
    ->middleware('tenant.public')
    ->name('calendar.event.download');

// Web pública Productos Latinos (/l/{tenant:slug})
Route::prefix('l/{tenant:slug}')
    ->middleware('tenant.public')
    ->group(function () {
        Route::get('/', [PublicCatalogController::class, 'show'])
            ->defaults('moduleKey', Module::KEY_LATINOS)
            ->name('public.latinos.show');
        Route::post('/pedido', [PublicCatalogController::class, 'store'])
            ->defaults('moduleKey', Module::KEY_LATINOS)
            ->name('public.latinos.store');
        Route::get('/pedido/{orderCode}', [PublicCatalogController::class, 'confirmation'])
            ->defaults('moduleKey', Module::KEY_LATINOS)
            ->name('public.latinos.confirmation');
    });

// Web pública Distribuidora 24h (/d/{tenant:slug})
Route::prefix('d/{tenant:slug}')
    ->middleware('tenant.public')
    ->group(function () {
        Route::get('/', [PublicCatalogController::class, 'show'])
            ->defaults('moduleKey', Module::KEY_DISTRIBUIDORA)
            ->name('public.distribuidora.show');
        Route::post('/pedido', [PublicCatalogController::class, 'store'])
            ->defaults('moduleKey', Module::KEY_DISTRIBUIDORA)
            ->name('public.distribuidora.store');
        Route::get('/pedido/{orderCode}', [PublicCatalogController::class, 'confirmation'])
            ->defaults('moduleKey', Module::KEY_DISTRIBUIDORA)
            ->name('public.distribuidora.confirmation');
    });

// Web pública Reformas (/ref/{tenant:slug})
Route::prefix('ref/{tenant:slug}')
    ->middleware('tenant.public')
    ->group(function () {
        Route::get('/', [PublicQuoteController::class, 'show'])
            ->defaults('moduleKey', Module::KEY_REFORMAS)
            ->name('public.reformas.show');
        Route::post('/presupuesto', [PublicQuoteController::class, 'store'])
            ->defaults('moduleKey', Module::KEY_REFORMAS)
            ->name('public.reformas.store');
        Route::get('/presupuesto/{quoteCode}', [PublicQuoteController::class, 'confirmation'])
            ->defaults('moduleKey', Module::KEY_REFORMAS)
            ->name('public.reformas.confirmation');
    });

// Web pública Limpieza (/lim/{tenant:slug})
Route::prefix('lim/{tenant:slug}')
    ->middleware('tenant.public')
    ->group(function () {
        Route::get('/', [PublicQuoteController::class, 'show'])
            ->defaults('moduleKey', Module::KEY_LIMPIEZA)
            ->name('public.limpieza.show');
        Route::post('/presupuesto', [PublicQuoteController::class, 'store'])
            ->defaults('moduleKey', Module::KEY_LIMPIEZA)
            ->name('public.limpieza.store');
        Route::get('/presupuesto/{quoteCode}', [PublicQuoteController::class, 'confirmation'])
            ->defaults('moduleKey', Module::KEY_LIMPIEZA)
            ->name('public.limpieza.confirmation');
    });

// Navegación GET a rutas de cierre de sesión de paneles Filament -> redirigir al login del panel
Route::get('/admin/logout', fn () => redirect()->route('filament.admin.auth.login'))
    ->name('admin.logout.get');
Route::get('/app/logout', fn () => redirect()->route('filament.app.auth.login'))
    ->name('app.logout.get');
Route::get('/app/{tenant}/logout', fn () => redirect()->route('filament.app.auth.login'))
    ->name('app.tenant.logout.get');

// Exportación CSV de Tesorería (UTF-8 BOM) aislada por tenant autenticado
Route::get('/app/{tenant:slug}/tesoreria/exportar-csv', CashflowExportController::class)
    ->middleware('auth')
    ->name('app.tesoreria.export');

// Módulo Comercial (/ventas) protegido por RBAC (is_sales o is_superadmin)
Route::prefix('ventas')->group(function () {
    Route::get('/login', [SalesAuthController::class, 'showLogin'])->name('sales.login');
    Route::post('/login', [SalesAuthController::class, 'login'])
        ->middleware('throttle:sales-login')
        ->name('sales.login.submit');
    Route::post('/logout', [SalesAuthController::class, 'logout'])->middleware('auth')->name('sales.logout');

    Route::get('/', [SalesCatalogController::class, 'index'])
        ->middleware('sales.access')
        ->name('sales.catalog');
});
