@extends('layouts.quotes', ['tenant' => $tenant, 'isLimpieza' => $isLimpieza])

@section('title', 'Solicitud registrada · ' . $tenant->name)

@section('header')
    <header class="border-b bg-white {{ $isLimpieza ? 'border-aqua-100' : 'border-sand-200' }}">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ $backUrl }}" class="font-display text-lg font-bold truncate {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">
                {{ $tenant->name }}
            </a>
            <a href="{{ $backUrl }}" class="text-xs font-semibold shrink-0 transition-colors duration-150 {{ $isLimpieza ? 'text-aqua-600 hover:text-petrol-900' : 'text-sand-600 hover:text-graphite-900' }}">
                Volver
            </a>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <div class="rounded-3xl border bg-white p-6 sm:p-8 shadow-sm {{ $isLimpieza ? 'border-aqua-200/90' : 'border-sand-200' }}">
        <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 px-3.5 py-1.5 text-xs font-semibold mb-5">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
            Solicitud registrada
        </div>

        <h1 class="font-display text-2xl sm:text-3xl font-bold {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">
            {{ $isLimpieza ? 'Solicitud de limpieza recibida en ' : 'Solicitud de presupuesto recibida en ' }}{{ $tenant->name }}
        </h1>
        <p class="mt-2 text-sm {{ $isLimpieza ? 'text-petrol-700' : 'text-graphite-500' }}">
            {{ $isLimpieza
                ? 'Hemos registrado tu solicitud. Puedes enviarnos el resumen directamente por WhatsApp para confirmar fecha y horario.'
                : 'Hemos registrado tu petición. Puedes enviarnos el resumen por WhatsApp para coordinar la visita técnica sin compromiso.' }}
        </p>

        <div class="mt-6 rounded-2xl border p-4 flex items-center justify-between gap-4 {{ $isLimpieza ? 'border-aqua-200 bg-aqua-50/50' : 'border-sand-200 bg-sand-50' }}">
            <span class="text-xs uppercase tracking-[0.12em] font-semibold {{ $isLimpieza ? 'text-petrol-700' : 'text-graphite-500' }}">Referencia</span>
            <span class="font-display text-xl font-bold tracking-wider" style="color: var(--brand-color);">{{ $quote->quote_code }}</span>
        </div>

        <dl class="mt-6 divide-y text-sm {{ $isLimpieza ? 'divide-aqua-100' : 'divide-sand-100' }}">
            <div class="py-3 flex justify-between gap-4">
                <dt class="{{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Servicio</dt>
                <dd class="font-semibold text-right {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $quote->service_type }}</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="{{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Cantidad indicada</dt>
                <dd class="font-semibold text-right {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">
                    {{ rtrim(rtrim((string) $quote->estimated_area_or_hours, '0'), '.') }} {{ $isLimpieza ? 'horas / viviendas' : 'm² / unidades' }}
                </dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="{{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Zona</dt>
                <dd class="font-semibold text-right {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $quote->location_zone }}</dd>
            </div>
            @if ($quote->estimated_budget)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="{{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Estimación orientativa</dt>
                    <dd class="font-bold text-right {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ number_format((float) $quote->estimated_budget, 2, ',', '.') }} €</dd>
                </div>
            @endif
            @if ($quote->preferred_date)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="{{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">
                        {{ $isLimpieza ? 'Fecha deseada' : 'Fecha preferente de visita' }}
                    </dt>
                    <dd class="font-semibold text-right {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $quote->preferred_date->format('d/m/Y') }}</dd>
                </div>
            @endif
            <div class="py-3 flex justify-between gap-4">
                <dt class="{{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Contacto</dt>
                <dd class="font-semibold text-right {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $quote->customer->name }} · {{ $quote->customer->phone }}</dd>
            </div>
            @if ($quote->details)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="{{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Detalles</dt>
                    <dd class="font-medium text-right {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $quote->details }}</dd>
                </div>
            @endif
            @if ($tenant->address)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="{{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Dirección</dt>
                    <dd class="font-medium text-right {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $tenant->address }}</dd>
                </div>
            @endif
        </dl>

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="quotes-btn-primary px-5 py-2.5 rounded-xl text-sm font-bold inline-flex items-center gap-2 shadow-sm">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                </svg>
                Enviar solicitud por WhatsApp
            </a>
            <a href="{{ $backUrl }}" class="px-5 py-2.5 rounded-xl border bg-white text-sm font-semibold transition-colors duration-150 {{ $isLimpieza ? 'border-aqua-200 text-petrol-900 hover:border-aqua-600' : 'border-sand-300 text-graphite-900 hover:border-graphite-900' }}">
                Nueva consulta
            </a>
        </div>
    </div>
</div>
@endsection
