@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', 'Suscripción y cobro SEPA · ' . $tenant->name)

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
            <span class="font-display font-bold text-lg text-[#121212]">ProDigital</span>
            <span class="text-xs text-[#57534E]">{{ $tenant->name }}</span>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
    <ol class="flex items-center gap-6 text-xs font-medium text-[#57534E] mb-8 border-b border-[#E5E5E0] pb-4">
        <li class="text-[#15803D]">01. Datos y módulo</li>
        <li class="text-[#15803D]">02. Firma eIDAS completada</li>
        <li class="text-[#121212] font-semibold">03. Activación SEPA / Tarjeta</li>
    </ol>

    <div class="editorial-card p-6 sm:p-8">
        <div class="inline-flex items-center rounded-md bg-[#15803D]/10 text-[#15803D] px-3 py-1 text-xs font-semibold mb-4">
            Contrato firmado el {{ $contract->signed_at?->format('d/m/Y H:i') }}
        </div>

        <h1 class="text-2xl font-display font-bold text-[#121212]">Activa tu suscripción mensual</h1>
        <p class="mt-2 text-sm text-[#57534E]">
            Serás redirigido a la pasarela segura de Stripe para autorizar el mandato SEPA Direct Debit o pago con tarjeta. En cuanto se confirme el pago, tu panel y web de reservas se activarán automáticamente.
        </p>

        @if ($errors->any())
            <div class="mt-5 rounded-md border border-[#B91C1C]/30 bg-[#B91C1C]/10 px-4 py-3 text-sm text-[#B91C1C]">
                {{ $errors->first() }}
            </div>
        @endif

        <dl class="mt-6 divide-y divide-[#E5E5E0] border-y border-[#E5E5E0] text-sm">
            <div class="py-3.5 flex justify-between">
                <dt class="text-[#57534E]">Negocio</dt>
                <dd class="font-medium text-[#121212]">{{ $tenant->name }} ({{ $tenant->nif }})</dd>
            </div>
            <div class="py-3.5 flex justify-between">
                <dt class="text-[#57534E]">Módulo seleccionado</dt>
                <dd class="font-medium text-[#121212]">{{ $module->name }}</dd>
            </div>
            <div class="py-3.5 flex justify-between">
                <dt class="text-[#57534E]">Métodos admitidos</dt>
                <dd class="font-medium text-[#121212]">Domiciliación SEPA / Tarjeta</dd>
            </div>
            <div class="py-3.5 flex justify-between">
                <dt class="text-[#57534E]">Cuota recurrente</dt>
                <dd class="font-display font-bold text-[#121212]">{{ number_format((float) $module->monthly_price, 2, ',', '.') }} EUR / mes</dd>
            </div>
        </dl>

        <div class="mt-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <p class="text-xs text-[#57534E]">
                Cumplimiento PCI-DSS y RGPD: no guardamos datos bancarios ni IBAN en nuestros servidores.
            </p>
            <form method="POST" action="{{ route('onboarding.billing.checkout', ['tenant' => $tenant->slug]) }}">
                @csrf
                <button type="submit" class="btn-brand px-6 py-3 rounded-md text-sm font-semibold shrink-0">
                    {{ $isSandbox ? 'Abrir Stripe Checkout (Sandbox)' : 'Ir a Stripe Checkout' }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
