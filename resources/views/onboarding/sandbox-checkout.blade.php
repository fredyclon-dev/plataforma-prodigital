@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', 'Stripe Checkout Sandbox · ' . $tenant->name)

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
            <span class="font-display font-bold text-lg text-[#121212]">Stripe Billing · Sandbox Local</span>
            <span class="text-xs font-mono text-[#57534E]">{{ $sessionId }}</span>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10">
    <div class="editorial-card p-6 sm:p-8">
        <div class="inline-flex items-center rounded-md bg-[#B45309]/10 text-[#B45309] px-3 py-1 text-xs font-semibold mb-4">
            Simulador local · Firma HMAC-SHA256 verificada
        </div>

        <h1 class="text-2xl font-display font-bold text-[#121212]">Autorización de suscripción — {{ $module->name }}</h1>
        <p class="mt-2 text-sm text-[#57534E]">
            Este entorno sandbox simula la respuesta firmada del webhook de Stripe (<code class="text-xs">checkout.session.completed</code> o <code class="text-xs">invoice.payment_failed</code>) para verificar el ciclo completo de activación y suspensión sin introducir datos bancarios reales.
        </p>

        <div class="mt-6 rounded-md border border-[#E5E5E0] bg-[#F8F7F4] p-4 flex items-center justify-between text-sm">
            <div>
                <p class="font-semibold text-[#121212]">{{ $tenant->name }}</p>
                <p class="text-xs text-[#57534E]">Customer ID: {{ $tenant->stripe_customer_id }}</p>
            </div>
            <p class="text-lg font-display font-bold text-[#121212]">{{ number_format((float) $module->monthly_price, 2, ',', '.') }} €/mes</p>
        </div>

        <form method="POST" action="{{ route('onboarding.billing.sandbox.simulate', ['tenant' => $tenant->slug]) }}" class="mt-6 space-y-5">
            @csrf

            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[#57534E] mb-2">Método de cobro simulado</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="payment_method" value="sepa_debit" checked class="peer sr-only">
                        <div class="p-3.5 rounded-md border border-[#E5E5E0] peer-checked:border-[#121212] peer-checked:bg-[#F8F7F4] text-sm">
                            <p class="font-semibold text-[#121212]">SEPA Direct Debit</p>
                            <p class="text-xs text-[#57534E] mt-0.5">Mandato domiciliado (gestionado por Stripe)</p>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="payment_method" value="card" class="peer sr-only">
                        <div class="p-3.5 rounded-md border border-[#E5E5E0] peer-checked:border-[#121212] peer-checked:bg-[#F8F7F4] text-sm">
                            <p class="font-semibold text-[#121212]">Tarjeta corporativa</p>
                            <p class="text-xs text-[#57534E] mt-0.5">Cobro mensual automático</p>
                        </div>
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-[#E5E5E0] flex flex-wrap items-center gap-3">
                <button type="submit" name="outcome" value="paid" class="btn-brand px-5 py-3 rounded-md text-sm font-semibold">
                    Simular pago completado y activar negocio
                </button>
                <button type="submit" name="outcome" value="failed" class="px-5 py-3 rounded-md border border-[#B91C1C]/40 bg-[#B91C1C]/10 text-[#B91C1C] text-sm font-semibold hover:bg-[#B91C1C]/15 transition-colors duration-150">
                    Simular fallo de pago (suspender módulo)
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
