@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', 'Solicitud recibida · ' . $tenant->name)
@section('footer_left', $tenant->name . ($tenant->phone ? ' · Tel. ' . $tenant->phone : ''))

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-5 flex items-center justify-between">
            <span class="text-lg font-display font-bold text-[#121212]">{{ $tenant->name }}</span>
            <a href="{{ $backUrl }}" class="text-xs font-medium text-[#57534E] hover:text-[#121212]">Volver</a>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10">
    <div class="editorial-card p-6 sm:p-8">
        <div class="inline-flex items-center gap-2 rounded-md bg-[#15803D]/10 text-[#15803D] px-3 py-1.5 text-xs font-semibold mb-5">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
            Solicitud registrada
        </div>

        <h1 class="text-2xl sm:text-3xl font-display font-bold text-[#121212]">
            Presupuesto solicitado en {{ $tenant->name }}
        </h1>
        <p class="mt-2 text-sm text-[#57534E]">
            Hemos registrado tu petición. Puedes enviarnos los datos directamente por WhatsApp para coordinar fecha o visita técnica.
        </p>

        <div class="mt-6 rounded-md border border-[#E5E5E0] bg-[#F8F7F4] p-4 flex items-center justify-between">
            <span class="text-xs uppercase tracking-[0.12em] text-[#57534E] font-medium">Referencia</span>
            <span class="text-lg font-display font-bold text-[#121212] tracking-wider">{{ $quote->quote_code }}</span>
        </div>

        <dl class="mt-6 divide-y divide-[#E5E5E0] text-sm">
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-[#57534E]">Servicio</dt>
                <dd class="font-medium text-[#121212] text-right">{{ $quote->service_type }}</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-[#57534E]">Zona</dt>
                <dd class="font-medium text-[#121212] text-right">{{ $quote->location_zone }}</dd>
            </div>
            @if ($quote->estimated_budget)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-[#57534E]">Estimación orientativa</dt>
                    <dd class="font-semibold text-[#121212] text-right">{{ number_format((float) $quote->estimated_budget, 2, ',', '.') }} €</dd>
                </div>
            @endif
            @if ($quote->preferred_date)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-[#57534E]">Fecha deseada</dt>
                    <dd class="font-medium text-[#121212] text-right">{{ $quote->preferred_date->format('d/m/Y') }}</dd>
                </div>
            @endif
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-[#57534E]">Contacto</dt>
                <dd class="font-medium text-[#121212] text-right">{{ $quote->customer->name }} · {{ $quote->customer->phone }}</dd>
            </div>
        </dl>

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn-brand px-5 py-2.5 rounded-md text-sm font-semibold">
                Enviar solicitud por WhatsApp
            </a>
            <a href="{{ $backUrl }}" class="px-5 py-2.5 rounded-md border border-[#E5E5E0] bg-white text-sm font-medium text-[#121212] hover:border-[#121212] transition-colors duration-150">
                Nueva consulta
            </a>
        </div>
    </div>
</div>
@endsection
