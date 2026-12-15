@extends('layouts.pistas', ['tenant' => $tenant])

@section('title', 'Pista reservada · ' . $tenant->name)

@section('header')
    <header class="bg-navy-900 border-b border-white/10">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('public.pistas.show', ['tenant' => $tenant->slug]) }}" class="font-display text-lg font-bold text-white truncate">
                {{ $tenant->name }}
            </a>
            <a href="{{ route('public.pistas.show', ['tenant' => $tenant->slug]) }}" class="text-xs font-semibold text-pitch-400 hover:text-white transition-colors shrink-0">
                Volver a pistas
            </a>
        </div>
    </header>
@endsection

@section('content')
@php
    $sportLabel = \App\Models\SportsCourt::SPORT_TYPES[$booking->court->sport_type] ?? $booking->court->sport_type;
@endphp
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
        <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 px-3.5 py-1.5 text-xs font-bold mb-5">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="20 6 9 17 4 12" />
            </svg>
            Pista confirmada
        </div>

        <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-navy-900 leading-tight">
            {{ $booking->court->name }} reservada para el {{ $booking->date->format('d/m/Y') }}
        </h1>
        <p class="mt-2 text-sm text-slate-600">
            Presenta tu código de reserva en recepción 10 minutos antes del inicio del partido.
        </p>

        <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4 flex items-center justify-between gap-4">
            <span class="text-xs uppercase tracking-[0.12em] text-slate-500 font-bold">Código de reserva</span>
            <span class="font-display text-xl font-extrabold tracking-wider text-navy-900">{{ $booking->booking_code }}</span>
        </div>

        <dl class="mt-6 divide-y divide-slate-100 text-sm">
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-slate-500">Instalación</dt>
                <dd class="font-semibold text-navy-900 text-right">{{ $booking->court->name }}</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-slate-500">Modalidad</dt>
                <dd class="font-medium text-slate-800 text-right">
                    {{ $sportLabel }} · {{ $booking->court->is_covered ? 'Cubierta' : 'Exterior' }}@if ($booking->court->surface) · {{ $booking->court->surface }}@endif
                </dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-slate-500">Fecha</dt>
                <dd class="font-semibold text-navy-900 text-right">{{ $booking->date->format('d/m/Y') }}</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-slate-500">Horario</dt>
                <dd class="font-semibold text-navy-900 text-right">{{ substr((string) $booking->start_time, 0, 5) }} - {{ substr((string) $booking->end_time, 0, 5) }}</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-slate-500">Importe</dt>
                <dd class="font-extrabold text-navy-900 text-right">{{ number_format((float) $booking->total_price, 2, ',', '.') }} €</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-slate-500">Titular</dt>
                <dd class="font-semibold text-navy-900 text-right">{{ $booking->customer->name }} · {{ $booking->customer->phone }}</dd>
            </div>
            @if ($tenant->address)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500">Ubicación</dt>
                    <dd class="font-medium text-slate-800 text-right">{{ $tenant->address }}</dd>
                </div>
            @endif
        </dl>

        <div class="mt-8 flex flex-wrap gap-3">
            @if (! empty($whatsappConfirmUrl))
                <a href="{{ $whatsappConfirmUrl }}" target="_blank" rel="noopener noreferrer" class="pistas-btn-primary px-5 py-2.5 rounded-xl text-sm font-bold inline-flex items-center gap-2 shadow-sm">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                    </svg>
                    Enviar reserva por WhatsApp
                </a>
            @endif
            <a href="{{ $googleCalendarUrl }}" target="_blank" rel="noopener noreferrer" class="px-5 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold inline-flex items-center gap-2 transition-colors">
                <svg class="w-4 h-4 text-pitch-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                    <line x1="16" y1="2" x2="16" y2="6" />
                    <line x1="8" y1="2" x2="8" y2="6" />
                    <line x1="3" y1="10" x2="21" y2="10" />
                </svg>
                Añadir a Google Calendar
            </a>
            <a href="{{ $icsDownloadUrl }}" class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-navy-900 hover:border-navy-900 transition-colors">
                Descargar evento .ics
            </a>
            <a href="{{ route('public.pistas.show', ['tenant' => $tenant->slug]) }}" class="px-5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm font-medium text-slate-600 hover:text-navy-900 transition-colors">
                Reservar otra pista
            </a>
        </div>
    </div>
</div>
@endsection
