@extends('layouts.restaurant', ['tenant' => $tenant])

@section('title', 'Mesa confirmada · ' . $tenant->name)

@section('header')
    <header class="border-b border-white/10 bg-charcoal-900 text-bone-50">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('public.restaurante.show', ['tenant' => $tenant->slug]) }}" class="font-restaurant-editorial text-xl font-bold text-white truncate">
                {{ $tenant->name }}
            </a>
            <a href="{{ route('public.restaurante.show', ['tenant' => $tenant->slug]) }}" class="text-xs font-semibold text-gold-300 hover:text-white transition-colors duration-150 shrink-0">
                Volver a la carta
            </a>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <div class="rounded-3xl border border-bone-200 bg-white p-6 sm:p-8 shadow-sm">
        <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 px-3.5 py-1.5 text-xs font-semibold mb-5">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
            Mesa confirmada
        </div>

        <h1 class="font-restaurant-editorial text-2xl sm:text-4xl font-bold text-charcoal-900">
            Reserva para {{ $reservation->party_size }} {{ $reservation->party_size === 1 ? 'persona' : 'personas' }} el {{ $reservation->date->format('d/m/Y') }} a las {{ substr((string) $reservation->time_slot, 0, 5) }}
        </h1>
        <p class="mt-2 text-sm text-charcoal-700/80">
            Conserva tu código de referencia para cualquier modificación en {{ $tenant->name }}.
        </p>

        <div class="mt-6 rounded-2xl border border-bone-200 bg-bone-50 p-4 flex items-center justify-between gap-4">
            <span class="text-xs uppercase tracking-[0.12em] text-charcoal-700 font-semibold">Código de reserva</span>
            <span class="font-restaurant-editorial text-xl font-bold tracking-wider text-gold-600">{{ $reservation->booking_code }}</span>
        </div>

        <dl class="mt-6 divide-y divide-bone-100 text-sm">
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-charcoal-700/75">Fecha y turno</dt>
                <dd class="font-semibold text-charcoal-900 text-right">{{ $reservation->date->format('d/m/Y') }} · {{ substr((string) $reservation->time_slot, 0, 5) }} h</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-charcoal-700/75">Comensales</dt>
                <dd class="font-semibold text-charcoal-900 text-right">{{ $reservation->party_size }} {{ $reservation->party_size === 1 ? 'persona' : 'personas' }}</dd>
            </div>
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-charcoal-700/75">Zona</dt>
                <dd class="font-semibold text-charcoal-900 text-right">{{ \App\Models\RestaurantReservation::ZONE_PREFERENCES[$reservation->zone_preference] ?? $reservation->zone_preference }}</dd>
            </div>
            @if ($reservation->table)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-charcoal-700/75">Mesa asignada</dt>
                    <dd class="font-semibold text-charcoal-900 text-right">{{ $reservation->table->name }}</dd>
                </div>
            @endif
            <div class="py-3 flex justify-between gap-4">
                <dt class="text-charcoal-700/75">Titular</dt>
                <dd class="font-semibold text-charcoal-900 text-right">{{ $reservation->customer->name }} · {{ $reservation->customer->phone }}</dd>
            </div>
            @if ($reservation->notes)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-charcoal-700/75">Alergias / Notas</dt>
                    <dd class="font-medium text-charcoal-900 text-right">{{ $reservation->notes }}</dd>
                </div>
            @endif
            @if ($tenant->address)
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-charcoal-700/75">Dirección</dt>
                    <dd class="font-medium text-charcoal-900 text-right">{{ $tenant->address }}</dd>
                </div>
            @endif
        </dl>

        <div class="mt-8 flex flex-wrap gap-3">
            @if (! empty($whatsappConfirmUrl))
                <a href="{{ $whatsappConfirmUrl }}" target="_blank" rel="noopener noreferrer" class="restaurant-btn-primary px-5 py-2.5 rounded-xl text-sm font-bold inline-flex items-center gap-2 shadow-sm">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                    </svg>
                    Enviar reserva por WhatsApp
                </a>
            @endif
            @if (! empty($googleCalendarUrl))
                <a href="{{ $googleCalendarUrl }}" target="_blank" rel="noopener noreferrer" class="px-5 py-2.5 rounded-xl border border-bone-200 bg-bone-50 text-sm font-semibold text-charcoal-900 hover:border-charcoal-900 transition-colors duration-150 inline-flex items-center gap-2">
                    <svg class="w-4 h-4 text-gold-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    Añadir a Google Calendar
                </a>
            @endif
            @if (! empty($icsDownloadUrl))
                <a href="{{ $icsDownloadUrl }}" class="px-5 py-2.5 rounded-xl border border-bone-200 bg-white text-sm font-semibold text-charcoal-900 hover:border-charcoal-900 transition-colors duration-150">
                    Descargar evento .ics
                </a>
            @endif
            <a href="{{ route('public.restaurante.show', ['tenant' => $tenant->slug]) }}" class="px-5 py-2.5 rounded-xl border border-bone-200 text-sm font-medium text-charcoal-700 hover:text-charcoal-900 transition-colors duration-150">
                Ver carta digital
            </a>
        </div>
    </div>
</div>
@endsection
