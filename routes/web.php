<?php

use App\Http\Controllers\CalendarFeedController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\PublicCourtController;
use App\Http\Controllers\PublicNailsController;
use App\Http\Controllers\PublicRestaurantController;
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
    Route::post('/', [OnboardingController::class, 'store'])->name('onboarding.store');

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
