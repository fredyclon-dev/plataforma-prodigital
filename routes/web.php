<?php

use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PublicBookingController;
use App\Models\Tenant;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $demoTenants = Schema::hasTable('tenants')
        ? Tenant::where('status', Tenant::STATUS_ACTIVE)->orderBy('name')->limit(6)->get()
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

// Web pública de reservas por negocio (/b/{tenant:slug})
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
