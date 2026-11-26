@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', 'Reservar pista · ' . $tenant->name)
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
                    <p class="text-xs text-[#57534E] truncate">Reserva de pistas deportivas · Parrilla en vivo</p>
                </div>
            </div>
            @if ($tenant->phone)
                <a href="tel:{{ preg_replace('/\s+/', '', $tenant->phone) }}" class="hidden sm:inline-flex items-center gap-1.5 text-xs font-medium text-[#57534E] hover:text-[#121212]">
                    {{ $tenant->phone }}
                </a>
            @endif
        </div>
    </header>
@endsection

@section('content')
@php
    $courtsData = $courts->map(fn ($c) => [
        'id' => $c->id,
        'name' => $c->name,
        'sport_type' => $c->sport_type,
        'sport_label' => $sportTypes[$c->sport_type] ?? $c->sport_type,
        'surface' => $c->surface,
        'is_covered' => (bool) $c->is_covered,
        'hourly_rate' => number_format((float) $c->hourly_rate, 2, ',', '.'),
    ])->values();
@endphp

<div
    class="max-w-3xl mx-auto px-4 sm:px-6 py-8 pb-28 sm:pb-12"
    x-data="courtBookingFlow({
        courts: @js($courtsData),
        slotsUrl: @js(route('public.pistas.slots', ['tenant' => $tenant->slug])),
        initialCourtId: @js(old('court_id') ? (int) old('court_id') : ($courts->first()?->id)),
        initialDate: @js(old('date', $dates[0]['value'] ?? now()->format('Y-m-d'))),
        initialTime: @js(old('start_time')),
    })"
    x-init="init()"
>
    <div class="mb-8 text-left">
        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#57534E] mb-2">Disponibilidad horaria</p>
        <h2 class="text-2xl sm:text-3xl font-display font-bold text-[#121212] leading-tight">
            Reserva tu pista en {{ $tenant->name }}
        </h2>
        <p class="mt-2 text-sm text-[#57534E]">
            Filtra por deporte, selecciona pista y bloquea tu franja de 60 minutos al instante.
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

    <form method="POST" action="{{ route('public.pistas.store', ['tenant' => $tenant->slug]) }}" class="space-y-6">
        @csrf
        <input type="hidden" name="court_id" :value="selectedCourtId ?? ''">
        <input type="hidden" name="date" :value="selectedDate ?? ''">
        <input type="hidden" name="start_time" :value="selectedTime ?? ''">

        {{-- Paso 1: Pista --}}
        <section class="editorial-card p-5 sm:p-6">
            <div class="flex items-baseline justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-xs font-semibold border border-[#E5E5E0] text-[#121212]">1</span>
                    <h3 class="text-base font-display font-semibold text-[#121212]">Deporte y pista</h3>
                </div>
                <span class="text-xs text-[#57534E]" x-text="selectedCourt ? selectedCourt.name : 'Selecciona pista'"></span>
            </div>

            <div class="flex flex-wrap gap-2 mb-4">
                <button
                    type="button"
                    @click="activeSport = 'all'"
                    class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors duration-150"
                    :class="activeSport === 'all' ? 'border-[#121212] bg-[#121212] text-white' : 'border-[#E5E5E0] bg-white text-[#57534E] hover:text-[#121212]'"
                >
                    Todas las pistas
                </button>
                @foreach ($sportTypes as $key => $label)
                    <button
                        type="button"
                        @click="activeSport = '{{ $key }}'"
                        class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors duration-150"
                        :class="activeSport === '{{ $key }}' ? 'border-[#121212] bg-[#121212] text-white' : 'border-[#E5E5E0] bg-white text-[#57534E] hover:text-[#121212]'"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @forelse ($courts as $court)
                    <button
                        type="button"
                        x-show="activeSport === 'all' || activeSport === '{{ $court->sport_type }}'"
                        @click="selectCourt({{ $court->id }})"
                        class="w-full text-left p-4 rounded-md border transition-colors duration-150"
                        :class="selectedCourtId === {{ $court->id }}
                            ? 'border-[#121212] bg-[#F8F7F4]'
                            : 'border-[#E5E5E0] bg-white hover:border-[#57534E]'"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-sm font-semibold text-[#121212]">{{ $court->name }}</span>
                            <span class="text-sm font-semibold text-[#121212] shrink-0">{{ number_format((float) $court->hourly_rate, 2, ',', '.') }} €/h</span>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-[#57534E]">
                            <span>{{ $sportTypes[$court->sport_type] ?? $court->sport_type }}</span>
                            <span>·</span>
                            <span>{{ $court->is_covered ? 'Cubierta' : 'Exterior' }}</span>
                            @if ($court->surface)
                                <span>·</span>
                                <span>{{ $court->surface }}</span>
                            @endif
                        </div>
                    </button>
                @empty
                    <p class="text-sm text-[#57534E] col-span-2">No hay pistas activas disponibles.</p>
                @endforelse
            </div>
        </section>

        {{-- Paso 2: Día y Parrilla Horaria --}}
        <section class="editorial-card p-5 sm:p-6">
            <div class="flex items-baseline justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-xs font-semibold border border-[#E5E5E0] text-[#121212]">2</span>
                    <h3 class="text-base font-display font-semibold text-[#121212]">Día y hora (60 min)</h3>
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
                <template x-if="!selectedCourtId">
                    <p class="text-sm text-[#57534E] py-3 border border-dashed border-[#E5E5E0] rounded-md px-4">
                        Selecciona una pista para consultar la parrilla horaria.
                    </p>
                </template>
                <template x-if="selectedCourtId && loadingSlots">
                    <p class="text-sm text-[#57534E] py-3">Consultando parrilla...</p>
                </template>
                <template x-if="selectedCourtId && !loadingSlots && slots.length === 0">
                    <p class="text-sm text-[#B45309] bg-[#B45309]/10 border border-[#B45309]/20 rounded-md px-4 py-3">
                        Pista completa para este día. Prueba con otra pista o fecha.
                    </p>
                </template>
                <div class="grid grid-cols-3 sm:grid-cols-5 gap-2" x-show="selectedCourtId && !loadingSlots && slots.length > 0">
                    <template x-for="slot in slots" :key="slot">
                        <button
                            type="button"
                            @click="selectedTime = slot"
                            class="py-2.5 px-3 rounded-md border text-sm font-medium transition-colors duration-150"
                            :style="selectedTime === slot ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: #FFFFFF;' : ''"
                            :class="selectedTime === slot ? '' : 'border-[#E5E5E0] bg-white text-[#121212] hover:border-[#121212]'"
                            x-text="slot"
                        ></button>
                    </template>
                </div>
            </div>
        </section>

        {{-- Paso 3: Datos del jugador --}}
        <section class="editorial-card p-5 sm:p-6">
            <div class="flex items-center gap-2.5 mb-4">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-xs font-semibold border border-[#E5E5E0] text-[#121212]">3</span>
                <h3 class="text-base font-display font-semibold text-[#121212]">Datos de la reserva</h3>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="customer_name" class="block text-xs font-medium text-[#121212] mb-1.5">Nombre y apellidos</label>
                    <input id="customer_name" name="customer_name" type="text" required value="{{ old('customer_name') }}" placeholder="Ej. Carlos Pons" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div>
                    <label for="customer_phone" class="block text-xs font-medium text-[#121212] mb-1.5">Teléfono móvil</label>
                    <input id="customer_phone" name="customer_phone" type="tel" required value="{{ old('customer_phone') }}" placeholder="Ej. 600 450 900" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label for="customer_email" class="block text-xs font-medium text-[#121212] mb-1.5">Correo electrónico (opcional)</label>
                    <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" placeholder="jugador@correo.com" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
            </div>

            <div class="mt-6 hidden sm:flex items-center justify-between gap-4 pt-5 border-t border-[#E5E5E0]">
                <div class="text-xs text-[#57534E]">
                    <template x-if="selectedCourt && selectedTime">
                        <span><strong class="text-[#121212]" x-text="selectedCourt.name"></strong> · <span x-text="selectedDate"></span> a las <strong class="text-[#121212]" x-text="selectedTime"></strong> · <span x-text="selectedCourt.hourly_rate + ' €'"></span></span>
                    </template>
                    <template x-if="!selectedCourt || !selectedTime">
                        <span>Selecciona pista y horario para reservar.</span>
                    </template>
                </div>
                <button type="submit" :disabled="!canSubmit" class="btn-brand px-6 py-3 rounded-md text-sm font-semibold disabled:opacity-40 disabled:cursor-not-allowed">
                    Reservar pista
                </button>
            </div>
        </section>

        <div class="sm:hidden fixed inset-x-0 bottom-0 z-30 bg-white border-t border-[#E5E5E0] px-4 py-3">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-[#121212] truncate" x-text="selectedCourt ? selectedCourt.name : 'Selecciona pista'"></p>
                    <p class="text-[11px] text-[#57534E] truncate" x-text="selectedTime ? (selectedDate + ' · ' + selectedTime + ' · ' + (selectedCourt?.hourly_rate ?? '') + ' €') : 'Elige hora'"></p>
                </div>
                <button type="submit" :disabled="!canSubmit" class="btn-brand px-5 py-2.5 rounded-md text-sm font-semibold shrink-0 disabled:opacity-40">
                    Reservar
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function courtBookingFlow(config) {
    return {
        courts: config.courts,
        slotsUrl: config.slotsUrl,
        activeSport: 'all',
        selectedCourtId: config.initialCourtId,
        selectedDate: config.initialDate,
        selectedTime: config.initialTime,
        slots: [],
        loadingSlots: false,

        get selectedCourt() {
            return this.courts.find(c => c.id === this.selectedCourtId) || null;
        },
        get canSubmit() {
            return Boolean(this.selectedCourtId && this.selectedDate && this.selectedTime);
        },
        init() {
            if (this.selectedCourtId && this.selectedDate) {
                this.fetchSlots();
            }
        },
        selectCourt(id) {
            this.selectedCourtId = id;
            this.selectedTime = null;
            this.fetchSlots();
        },
        selectDate(date) {
            this.selectedDate = date;
            this.selectedTime = null;
            this.fetchSlots();
        },
        async fetchSlots() {
            if (!this.selectedCourtId || !this.selectedDate) {
                this.slots = [];
                return;
            }
            this.loadingSlots = true;
            try {
                const params = new URLSearchParams({
                    court_id: this.selectedCourtId,
                    date: this.selectedDate,
                });
                const res = await fetch(`${this.slotsUrl}?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) { this.slots = []; return; }
                const data = await res.json();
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
