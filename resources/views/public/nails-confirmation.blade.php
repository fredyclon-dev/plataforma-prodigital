@extends('layouts.nails', ['tenant' => $tenant])

@section('title', 'Cita confirmada · ' . $tenant->name)

@section('header')
    <header class="border-b border-nude-200/80 bg-cream-50/95">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('public.nails.show', ['tenant' => $tenant->slug]) }}" class="font-nails-editorial text-xl font-bold text-espresso-900 truncate">
                {{ $tenant->name }}
            </a>
            <a href="{{ route('public.nails.show', ['tenant' => $tenant->slug]) }}" class="text-xs font-semibold text-nude-600 hover:text-espresso-900 transition-colors duration-150 shrink-0">
                Volver al salón
            </a>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <div class="rounded-3xl border border-champagne-500/35 bg-white p-6 sm:p-8 shadow-sm">
        <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 px-3.5 py-1.5 text-xs font-semibold mb-5">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
            Cita confirmada
        </div>

        <h1 class="font-nails-editorial text-2xl sm:text-4xl font-bold text-espresso-900">
            Te esperamos el {{ $appointment->date->format('d/m/Y') }} a las {{ substr((string) $appointment->start_time, 0, 5) }}
        </h1>
        <p class="mt-2 text-sm text-espresso-600">
            Conserva tu código de reserva para cualquier consulta o modificación en {{ $tenant->name }}.
        </p>

        <div class="mt-6 rounded-2xl border border-nude-200 bg-cream-50 p-4 flex items-center justify-between gap-4">
            <span class="text-xs uppercase tracking-[0.12em] text-espresso-600 font-semibold">Código de reserva</span>
            <span class="font-nails-editorial text-xl font-bold tracking-wider" style="color: var(--brand-color);">{{ $appointment->booking_code }}</span>
        </div>

        <dl class="mt-6 divide-y divide-nude-100 text-sm">
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-espresso-600">Tratamiento</dt>
                <dd class="font-semibold text-espresso-900 text-right">{{ $appointment->service->name }} ({{ $appointment->service->duration_minutes }} min)</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-espresso-600">Especialista</dt>
                <dd class="font-semibold text-espresso-900 text-right">{{ $appointment->specialist->name }}</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-espresso-600">Horario</dt>
                <dd class="font-semibold text-espresso-900 text-right">{{ substr((string) $appointment->start_time, 0, 5) }} - {{ substr((string) $appointment->end_time, 0, 5) }}</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-espresso-600">Importe en salón</dt>
                <dd class="font-bold text-espresso-900 text-right">{{ number_format((float) $appointment->service->price, 2, ',', '.') }} €</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-espresso-600">Clienta</dt>
                <dd class="font-semibold text-espresso-900 text-right">{{ $appointment->customer->name }} · {{ $appointment->customer->phone }}</dd>
            </div>
            @if ($appointment->notes)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-espresso-600">Preferencias</dt>
                    <dd class="font-medium text-espresso-900 text-right">{{ $appointment->notes }}</dd>
                </div>
            @endif
            @if ($tenant->address)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-espresso-600">Dirección</dt>
                    <dd class="font-medium text-espresso-900 text-right">{{ $tenant->address }}</dd>
                </div>
            @endif
        </dl>

        <div class="mt-8 flex flex-wrap gap-3">
            @if (! empty($whatsappConfirmUrl))
                <a href="{{ $whatsappConfirmUrl }}" target="_blank" rel="noopener noreferrer" class="nails-btn-primary px-5 py-2.5 rounded-full text-sm font-semibold inline-flex items-center gap-2 shadow-sm">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                    </svg>
                    Enviar cita por WhatsApp
                </a>
            @endif
            @if (! empty($googleCalendarUrl))
                <a href="{{ $googleCalendarUrl }}" target="_blank" rel="noopener noreferrer" class="px-5 py-2.5 rounded-full border border-nude-200 bg-cream-50 text-sm font-semibold text-espresso-900 hover:border-champagne-500 transition-colors duration-150 inline-flex items-center gap-2">
                    <svg class="w-4 h-4 text-champagne-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    Añadir a Google Calendar
                </a>
            @endif
            @if (! empty($icsDownloadUrl))
                <a href="{{ $icsDownloadUrl }}" class="px-5 py-2.5 rounded-full border border-nude-200 bg-white text-sm font-semibold text-espresso-900 hover:border-champagne-500 transition-colors duration-150">
                    Descargar evento .ics
                </a>
            @endif
            <a href="{{ route('public.nails.show', ['tenant' => $tenant->slug]) }}" class="px-5 py-2.5 rounded-full border border-nude-200/80 text-sm font-medium text-espresso-600 hover:text-espresso-900 transition-colors duration-150">
                Reservar otra cita
            </a>
        </div>
    </div>
</div>
@endsection
