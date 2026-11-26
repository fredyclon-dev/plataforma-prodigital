@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', 'Reserva confirmada · ' . $tenant->name)
@section('footer_left', $tenant->name . ($tenant->phone ? ' · Tel. ' . $tenant->phone : ''))

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-5 flex items-center justify-between">
            <span class="text-lg font-display font-bold text-[#121212]">{{ $tenant->name }}</span>
            <a href="{{ route('public.booking.show', ['tenant' => $tenant->slug]) }}" class="text-xs font-medium text-[#57534E] hover:text-[#121212] transition-colors duration-150">
                Nueva reserva
            </a>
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
            Reserva confirmada
        </div>

        <h1 class="text-2xl sm:text-3xl font-display font-bold text-[#121212]">
            Te esperamos el {{ $appointment->date->format('d/m/Y') }} a las {{ substr((string) $appointment->start_time, 0, 5) }}
        </h1>
        <p class="mt-2 text-sm text-[#57534E]">
            Guarda tu código de referencia para cualquier consulta o modificación en {{ $tenant->name }}.
        </p>

        <div class="mt-6 rounded-md border border-[#E5E5E0] bg-[#F8F7F4] p-4 flex items-center justify-between">
            <span class="text-xs uppercase tracking-[0.12em] text-[#57534E] font-medium">Código de reserva</span>
            <span class="text-lg font-display font-bold text-[#121212] tracking-wider">{{ $appointment->booking_code }}</span>
        </div>

        <dl class="mt-6 divide-y divide-[#E5E5E0] text-sm">
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-[#57534E]">Servicio</dt>
                <dd class="font-medium text-[#121212] text-right">{{ $appointment->service->name }} ({{ $appointment->service->duration_minutes }} min)</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-[#57534E]">Profesional</dt>
                <dd class="font-medium text-[#121212] text-right">{{ $appointment->barber->name }}</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-[#57534E]">Horario</dt>
                <dd class="font-medium text-[#121212] text-right">{{ substr((string) $appointment->start_time, 0, 5) }} - {{ substr((string) $appointment->end_time, 0, 5) }}</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-[#57534E]">Importe en local</dt>
                <dd class="font-semibold text-[#121212] text-right">{{ number_format((float) $appointment->service->price, 2, ',', '.') }} €</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-[#57534E]">Cliente</dt>
                <dd class="font-medium text-[#121212] text-right">{{ $appointment->customer->name }} · {{ $appointment->customer->phone }}</dd>
            </div>
        </dl>

        <div class="mt-8 flex flex-wrap gap-3">
            @if (! empty($googleCalendarUrl))
                <a href="{{ $googleCalendarUrl }}" target="_blank" rel="noopener" class="btn-brand px-5 py-2.5 rounded-md text-sm font-semibold inline-flex items-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    Añadir a Google Calendar
                </a>
            @endif
            @if (! empty($icsDownloadUrl))
                <a href="{{ $icsDownloadUrl }}" class="px-5 py-2.5 rounded-md border border-[#E5E5E0] bg-white text-sm font-medium text-[#121212] hover:border-[#121212] transition-colors duration-150">
                    Descargar evento .ics
                </a>
            @endif
            <a href="{{ route('public.booking.show', ['tenant' => $tenant->slug]) }}" class="px-5 py-2.5 rounded-md border border-[#E5E5E0] bg-white text-sm font-medium text-[#121212] hover:border-[#121212] transition-colors duration-150">
                Reservar otra cita
            </a>
            @if ($tenant->phone)
                <a href="tel:{{ preg_replace('/\s+/', '', $tenant->phone) }}" class="px-5 py-2.5 rounded-md border border-[#E5E5E0] bg-white text-sm font-medium text-[#57534E] hover:text-[#121212] hover:border-[#121212] transition-colors duration-150">
                    Llamar a {{ $tenant->name }}
                </a>
            @endif
        </div>
    </div>
</div>
@endsection
