@extends('layouts.barber', ['tenant' => $tenant])

@section('title', 'Reserva confirmada · ' . $tenant->name)

@section('header')
    <header class="border-b border-white/10 bg-matte-950">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('public.booking.show', ['tenant' => $tenant->slug]) }}" class="font-serif text-lg font-bold text-white">
                {{ $tenant->name }}
            </a>
            <a href="{{ route('public.booking.show', ['tenant' => $tenant->slug]) }}" class="text-xs font-medium text-zinc-400 hover:text-white transition-colors duration-150">
                Volver a la barbería
            </a>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <div class="rounded-lg border border-white/15 bg-matte-900 p-6 sm:p-8">
        <div class="inline-flex items-center gap-2 rounded-md bg-[#15803D]/20 border border-[#15803D]/40 text-emerald-300 px-3 py-1.5 text-xs font-semibold mb-5">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
            Reserva confirmada
        </div>

        <h1 class="font-serif text-2xl sm:text-3xl font-bold text-white">
            Te esperamos el {{ $appointment->date->format('d/m/Y') }} a las {{ substr((string) $appointment->start_time, 0, 5) }}
        </h1>
        <p class="mt-2 text-sm text-zinc-400">
            Guarda tu código de referencia para cualquier consulta o modificación en {{ $tenant->name }}.
        </p>

        <div class="mt-6 rounded-md border border-white/15 bg-matte-950 p-4 flex items-center justify-between">
            <span class="text-xs uppercase tracking-[0.12em] text-zinc-400 font-medium">Código de reserva</span>
            <span class="font-serif text-lg font-bold tracking-wider" style="color: var(--brand-color);">{{ $appointment->booking_code }}</span>
        </div>

        <dl class="mt-6 divide-y divide-white/10 text-sm">
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-zinc-400">Servicio</dt>
                <dd class="font-medium text-white text-right">{{ $appointment->service->name }} ({{ $appointment->service->duration_minutes }} min)</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-zinc-400">Profesional</dt>
                <dd class="font-medium text-white text-right">{{ $appointment->barber->name }}</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-zinc-400">Horario</dt>
                <dd class="font-medium text-white text-right">{{ substr((string) $appointment->start_time, 0, 5) }} - {{ substr((string) $appointment->end_time, 0, 5) }}</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-zinc-400">Importe en local</dt>
                <dd class="font-semibold text-white text-right">{{ number_format((float) $appointment->service->price, 2, ',', '.') }} €</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-zinc-400">Cliente</dt>
                <dd class="font-medium text-white text-right">{{ $appointment->customer->name }} · {{ $appointment->customer->phone }}</dd>
            </div>
            @if ($tenant->address)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-zinc-400">Dirección</dt>
                    <dd class="font-medium text-zinc-200 text-right">{{ $tenant->address }}</dd>
                </div>
            @endif
        </dl>

        <div class="mt-8 flex flex-wrap gap-3">
            @if (! empty($whatsappConfirmUrl))
                <a href="{{ $whatsappConfirmUrl }}" target="_blank" rel="noopener noreferrer" class="barber-btn-primary px-5 py-2.5 rounded-md text-sm font-semibold inline-flex items-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                    </svg>
                    Enviar cita por WhatsApp
                </a>
            @endif
            @if (! empty($googleCalendarUrl))
                <a href="{{ $googleCalendarUrl }}" target="_blank" rel="noopener noreferrer" class="px-5 py-2.5 rounded-md border border-white/15 bg-matte-950 text-sm font-medium text-white hover:border-white/40 transition-colors duration-150 inline-flex items-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    Añadir a Google Calendar
                </a>
            @endif
            @if (! empty($icsDownloadUrl))
                <a href="{{ $icsDownloadUrl }}" class="px-5 py-2.5 rounded-md border border-white/15 bg-matte-950 text-sm font-medium text-zinc-200 hover:border-white/40 transition-colors duration-150">
                    Descargar evento .ics
                </a>
            @endif
            <a href="{{ route('public.booking.show', ['tenant' => $tenant->slug]) }}" class="px-5 py-2.5 rounded-md border border-white/10 text-sm font-medium text-zinc-400 hover:text-white transition-colors duration-150">
                Reservar otra cita
            </a>
        </div>
    </div>
</div>
@endsection
