@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', 'Reservar cita · ' . $tenant->name)
@section('footer_left', $tenant->name . ($tenant->phone ? ' · Tel. ' . $tenant->phone : ''))

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                @if ($tenant->logo_path)
                    <img src="{{ asset('storage/' . $tenant->logo_path) }}" alt="{{ $tenant->name }}" class="w-10 h-10 rounded-md object-cover border border-[#E5E5E0]">
                @else
                    <div class="w-10 h-10 rounded-md flex items-center justify-center text-sm font-display font-bold text-white shrink-0" style="background-color: var(--brand-color);">
                        {{ strtoupper(substr($tenant->name, 0, 2)) }}
                    </div>
                @endif
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl font-display font-bold text-[#121212] truncate">{{ $tenant->name }}</h1>
                    <p class="text-xs text-[#57534E] truncate">Reserva de cita online · Confirmación inmediata</p>
                </div>
            </div>
            @if ($tenant->phone)
                <a href="tel:{{ preg_replace('/\s+/', '', $tenant->phone) }}" class="hidden sm:inline-flex items-center gap-1.5 text-xs font-medium text-[#57534E] hover:text-[#121212] transition-colors duration-150">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                    </svg>
                    {{ $tenant->phone }}
                </a>
            @endif
        </div>
    </header>
@endsection

@section('content')
@php
    $servicesData = $services->map(fn ($s) => [
        'id' => $s->id,
        'name' => $s->name,
        'duration_minutes' => $s->duration_minutes,
        'price' => number_format((float) $s->price, 2, ',', '.'),
    ])->values();

    $barbersData = $barbers->map(fn ($b) => [
        'id' => $b->id,
        'name' => $b->name,
        'specialty' => $b->specialty,
    ])->values();
@endphp

<div
    class="max-w-3xl mx-auto px-4 sm:px-6 py-8 pb-28 sm:pb-12"
    x-data="bookingFlow({
        services: @js($servicesData),
        barbers: @js($barbersData),
        dates: @js($dates),
        slotsUrl: @js(route('public.booking.slots', ['tenant' => $tenant->slug])),
        initialServiceId: @js(old('service_id') ? (int) old('service_id') : null),
        initialBarberId: @js(old('barber_id') ? (int) old('barber_id') : ($barbers->count() === 1 ? $barbers->first()->id : null)),
        initialDate: @js(old('date', $dates[0]['value'] ?? now()->format('Y-m-d'))),
        initialTime: @js(old('start_time')),
    })"
    x-init="init()"
>
    <div class="mb-8 text-left">
        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#57534E] mb-2">Agenda directa</p>
        <h2 class="text-2xl sm:text-3xl font-display font-bold text-[#121212] leading-tight">
            Reserva tu hora en {{ $tenant->name }}
        </h2>
        <p class="mt-2 text-sm text-[#57534E]">
            Elige servicio, profesional y franja horaria. Sin llamadas ni esperas.
        </p>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-[#B91C1C]/30 bg-[#B91C1C]/10 px-4 py-3 text-sm text-[#B91C1C]">
            <p class="font-semibold mb-1">Revisa los datos de tu reserva</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('public.booking.store', ['tenant' => $tenant->slug]) }}" class="space-y-6">
        @csrf
        <input type="hidden" name="service_id" :value="selectedServiceId ?? ''">
        <input type="hidden" name="barber_id" :value="selectedBarberId ?? ''">
        <input type="hidden" name="date" :value="selectedDate ?? ''">
        <input type="hidden" name="start_time" :value="selectedTime ?? ''">

        {{-- Paso 1: Servicio --}}
        <section class="editorial-card p-5 sm:p-6">
            <div class="flex items-baseline justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-xs font-semibold border border-[#E5E5E0] text-[#121212]">1</span>
                    <h3 class="text-base font-display font-semibold text-[#121212]">Servicio</h3>
                </div>
                <span class="text-xs text-[#57534E]" x-text="selectedService ? selectedService.name : 'Obligatorio'"></span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @forelse ($services as $service)
                    <button
                        type="button"
                        @click="selectService({{ $service->id }})"
                        class="w-full text-left p-4 rounded-md border transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2"
                        :class="selectedServiceId === {{ $service->id }}
                            ? 'border-[#121212] bg-[#F8F7F4]'
                            : 'border-[#E5E5E0] bg-white hover:border-[#57534E]'"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-sm font-semibold text-[#121212]">{{ $service->name }}</span>
                            <span class="text-sm font-semibold text-[#121212] shrink-0">{{ number_format((float) $service->price, 2, ',', '.') }} €</span>
                        </div>
                        <div class="mt-2 flex items-center gap-1.5 text-xs text-[#57534E]">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <span>{{ $service->duration_minutes }} minutos</span>
                        </div>
                    </button>
                @empty
                    <p class="text-sm text-[#57534E] col-span-2">No hay servicios activos publicados en este momento.</p>
                @endforelse
            </div>
        </section>

        {{-- Paso 2: Profesional --}}
        <section class="editorial-card p-5 sm:p-6">
            <div class="flex items-baseline justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-xs font-semibold border border-[#E5E5E0] text-[#121212]">2</span>
                    <h3 class="text-base font-display font-semibold text-[#121212]">Profesional</h3>
                </div>
                <span class="text-xs text-[#57534E]" x-text="selectedBarber ? selectedBarber.name : 'Obligatorio'"></span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @forelse ($barbers as $barber)
                    <button
                        type="button"
                        @click="selectBarber({{ $barber->id }})"
                        class="w-full text-left p-4 rounded-md border transition-colors duration-150 flex items-center justify-between gap-3"
                        :class="selectedBarberId === {{ $barber->id }}
                            ? 'border-[#121212] bg-[#F8F7F4]'
                            : 'border-[#E5E5E0] bg-white hover:border-[#57534E]'"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[#121212] truncate">{{ $barber->name }}</p>
                            <p class="text-xs text-[#57534E] truncate mt-0.5">{{ $barber->specialty ?: 'Barbero titular' }}</p>
                        </div>
                        <span
                            class="w-4 h-4 rounded-full border shrink-0 flex items-center justify-center"
                            :class="selectedBarberId === {{ $barber->id }} ? 'border-[#121212]' : 'border-[#E5E5E0]'"
                        >
                            <span
                                class="w-2 h-2 rounded-full"
                                x-show="selectedBarberId === {{ $barber->id }}"
                                style="background-color: var(--brand-color);"
                            ></span>
                        </span>
                    </button>
                @empty
                    <p class="text-sm text-[#57534E] col-span-2">No hay profesionales disponibles.</p>
                @endforelse
            </div>
        </section>

        {{-- Paso 3: Fecha y Hora --}}
        <section class="editorial-card p-5 sm:p-6">
            <div class="flex items-baseline justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-xs font-semibold border border-[#E5E5E0] text-[#121212]">3</span>
                    <h3 class="text-base font-display font-semibold text-[#121212]">Fecha y hora</h3>
                </div>
                <span class="text-xs text-[#57534E]" x-text="selectedTime ? (selectedDate + ' · ' + selectedTime) : 'Elige franja'"></span>
            </div>

            <div class="flex gap-2 overflow-x-auto pb-2 -mx-1 px-1">
                @foreach ($dates as $day)
                    <button
                        type="button"
                        @click="selectDate('{{ $day['value'] }}')"
                        class="shrink-0 w-16 py-2.5 px-2 rounded-md border text-center transition-colors duration-150"
                        :class="selectedDate === '{{ $day['value'] }}'
                            ? 'border-[#121212] bg-[#121212] text-white'
                            : 'border-[#E5E5E0] bg-white text-[#121212] hover:border-[#57534E]'"
                    >
                        <span class="block text-[11px] uppercase tracking-wide opacity-75">{{ $day['day_name'] }}</span>
                        <span class="block text-base font-display font-bold leading-tight mt-0.5">{{ $day['day_num'] }}</span>
                        <span class="block text-[11px] opacity-75">{{ $day['month'] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="mt-5">
                <template x-if="!selectedServiceId || !selectedBarberId">
                    <p class="text-sm text-[#57534E] py-3 border border-dashed border-[#E5E5E0] rounded-md px-4">
                        Selecciona primero un servicio y un profesional para consultar horas libres.
                    </p>
                </template>

                <template x-if="selectedServiceId && selectedBarberId && loadingSlots">
                    <p class="text-sm text-[#57534E] py-3">Consultando disponibilidad...</p>
                </template>

                <template x-if="selectedServiceId && selectedBarberId && !loadingSlots && slots.length === 0">
                    <p class="text-sm text-[#B45309] bg-[#B45309]/10 border border-[#B45309]/20 rounded-md px-4 py-3">
                        No quedan horas disponibles para este día. Prueba con otra fecha o profesional.
                    </p>
                </template>

                <div class="grid grid-cols-3 sm:grid-cols-5 gap-2" x-show="selectedServiceId && selectedBarberId && !loadingSlots && slots.length > 0">
                    <template x-for="slot in slots" :key="slot">
                        <button
                            type="button"
                            @click="selectedTime = slot"
                            class="py-2.5 px-3 rounded-md border text-sm font-medium transition-colors duration-150"
                            :style="selectedTime === slot ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: #FFFFFF;' : ''"
                            :class="selectedTime === slot
                                ? ''
                                : 'border-[#E5E5E0] bg-white text-[#121212] hover:border-[#121212]'"
                            x-text="slot"
                        ></button>
                    </template>
                </div>
            </div>
        </section>

        {{-- Paso 4: Datos del cliente --}}
        <section class="editorial-card p-5 sm:p-6">
            <div class="flex items-center gap-2.5 mb-4">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-xs font-semibold border border-[#E5E5E0] text-[#121212]">4</span>
                <h3 class="text-base font-display font-semibold text-[#121212]">Tus datos</h3>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="customer_name" class="block text-xs font-medium text-[#121212] mb-1.5">Nombre y apellidos</label>
                    <input
                        id="customer_name"
                        name="customer_name"
                        type="text"
                        required
                        value="{{ old('customer_name') }}"
                        placeholder="Ej. Toni Martorell"
                        class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] placeholder-[#57534E]/60 focus:border-[#121212] focus:outline-none"
                    >
                </div>

                <div>
                    <label for="customer_phone" class="block text-xs font-medium text-[#121212] mb-1.5">Teléfono móvil</label>
                    <input
                        id="customer_phone"
                        name="customer_phone"
                        type="tel"
                        required
                        value="{{ old('customer_phone') }}"
                        placeholder="Ej. 600 123 456"
                        class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] placeholder-[#57534E]/60 focus:border-[#121212] focus:outline-none"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="customer_email" class="block text-xs font-medium text-[#121212] mb-1.5">Correo electrónico (opcional)</label>
                    <input
                        id="customer_email"
                        name="customer_email"
                        type="email"
                        value="{{ old('customer_email') }}"
                        placeholder="nombre@correo.com"
                        class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] placeholder-[#57534E]/60 focus:border-[#121212] focus:outline-none"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="notes" class="block text-xs font-medium text-[#121212] mb-1.5">Notas para el barbero (opcional)</label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="2"
                        placeholder="Preferencias de corte o indicaciones breves"
                        class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] placeholder-[#57534E]/60 focus:border-[#121212] focus:outline-none"
                    >{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="mt-6 hidden sm:flex items-center justify-between gap-4 pt-5 border-t border-[#E5E5E0]">
                <div class="text-xs text-[#57534E]">
                    <template x-if="selectedService && selectedTime">
                        <span>
                            <strong class="text-[#121212]" x-text="selectedService.name"></strong>
                            · <span x-text="selectedDate"></span> a las <strong class="text-[#121212]" x-text="selectedTime"></strong>
                            · <span x-text="selectedService.price + ' €'"></span>
                        </span>
                    </template>
                    <template x-if="!selectedService || !selectedTime">
                        <span>Completa los pasos anteriores para confirmar tu reserva.</span>
                    </template>
                </div>
                <button
                    type="submit"
                    :disabled="!canSubmit"
                    class="btn-brand px-6 py-3 rounded-md text-sm font-semibold disabled:opacity-40 disabled:cursor-not-allowed"
                >
                    Confirmar reserva
                </button>
            </div>
        </section>

        {{-- Barra inferior fija en móvil para confirmar con el pulgar --}}
        <div class="sm:hidden fixed inset-x-0 bottom-0 z-30 bg-white border-t border-[#E5E5E0] px-4 py-3">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-[#121212] truncate" x-text="selectedService ? selectedService.name : 'Selecciona servicio'"></p>
                    <p class="text-[11px] text-[#57534E] truncate" x-text="selectedTime ? (selectedDate + ' · ' + selectedTime + ' · ' + (selectedService?.price ?? '') + ' €') : 'Elige profesional y hora'"></p>
                </div>
                <button
                    type="submit"
                    :disabled="!canSubmit"
                    class="btn-brand px-5 py-2.5 rounded-md text-sm font-semibold shrink-0 disabled:opacity-40 disabled:cursor-not-allowed"
                >
                    Confirmar
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function bookingFlow(config) {
    return {
        services: config.services,
        barbers: config.barbers,
        dates: config.dates,
        slotsUrl: config.slotsUrl,
        selectedServiceId: config.initialServiceId,
        selectedBarberId: config.initialBarberId,
        selectedDate: config.initialDate,
        selectedTime: config.initialTime,
        slots: [],
        loadingSlots: false,

        get selectedService() {
            return this.services.find(s => s.id === this.selectedServiceId) || null;
        },

        get selectedBarber() {
            return this.barbers.find(b => b.id === this.selectedBarberId) || null;
        },

        get canSubmit() {
            return Boolean(this.selectedServiceId && this.selectedBarberId && this.selectedDate && this.selectedTime);
        },

        init() {
            if (this.selectedServiceId && this.selectedBarberId && this.selectedDate) {
                this.fetchSlots();
            }
        },

        selectService(id) {
            this.selectedServiceId = id;
            this.selectedTime = null;
            this.fetchSlots();
        },

        selectBarber(id) {
            this.selectedBarberId = id;
            this.selectedTime = null;
            this.fetchSlots();
        },

        selectDate(date) {
            this.selectedDate = date;
            this.selectedTime = null;
            this.fetchSlots();
        },

        async fetchSlots() {
            if (!this.selectedServiceId || !this.selectedBarberId || !this.selectedDate) {
                this.slots = [];
                return;
            }

            this.loadingSlots = true;
            try {
                const params = new URLSearchParams({
                    service_id: this.selectedServiceId,
                    barber_id: this.selectedBarberId,
                    date: this.selectedDate,
                });
                const response = await fetch(`${this.slotsUrl}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!response.ok) {
                    this.slots = [];
                    return;
                }
                const data = await response.json();
                this.slots = Array.isArray(data.slots) ? data.slots : [];
                if (this.selectedTime && !this.slots.includes(this.selectedTime)) {
                    this.selectedTime = null;
                }
            } catch (e) {
                this.slots = [];
            } finally {
                this.loadingSlots = false;
            }
        },
    };
}
</script>
@endsection
