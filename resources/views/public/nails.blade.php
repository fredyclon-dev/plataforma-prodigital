@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', 'Reservar tratamiento · ' . $tenant->name)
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
                    <p class="text-xs text-[#57534E] truncate">Uñas y Estética · Reserva online</p>
                </div>
            </div>
            @if ($tenant->phone)
                <a href="tel:{{ preg_replace('/\s+/', '', $tenant->phone) }}" class="hidden sm:inline-flex items-center gap-1.5 text-xs font-medium text-[#57534E] hover:text-[#121212] transition-colors duration-150">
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
        'category' => $s->category,
        'category_label' => $categories[$s->category] ?? $s->category,
        'duration_minutes' => $s->duration_minutes,
        'price' => number_format((float) $s->price, 2, ',', '.'),
    ])->values();

    $specialistsData = $specialists->map(fn ($sp) => [
        'id' => $sp->id,
        'name' => $sp->name,
        'specialty' => $sp->specialty,
    ])->values();
@endphp

<div
    class="max-w-3xl mx-auto px-4 sm:px-6 py-8 pb-28 sm:pb-12"
    x-data="nailsBookingFlow({
        services: @js($servicesData),
        specialists: @js($specialistsData),
        slotsUrl: @js(route('public.nails.slots', ['tenant' => $tenant->slug])),
        initialServiceId: @js(old('service_id') ? (int) old('service_id') : null),
        initialSpecialistId: @js(old('specialist_id') ? (int) old('specialist_id') : ($specialists->count() === 1 ? $specialists->first()->id : null)),
        initialDate: @js(old('date', $dates[0]['value'] ?? now()->format('Y-m-d'))),
        initialTime: @js(old('start_time')),
    })"
    x-init="init()"
>
    <div class="mb-8 text-left">
        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#57534E] mb-2">Cita previa</p>
        <h2 class="text-2xl sm:text-3xl font-display font-bold text-[#121212] leading-tight">
            Reserva tu tratamiento en {{ $tenant->name }}
        </h2>
        <p class="mt-2 text-sm text-[#57534E]">
            Selecciona categoría, tratamiento, especialista y franja horaria disponible.
        </p>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-[#B91C1C]/30 bg-[#B91C1C]/10 px-4 py-3 text-sm text-[#B91C1C]">
            <p class="font-semibold mb-1">Revisa los datos de tu cita</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('public.nails.store', ['tenant' => $tenant->slug]) }}" class="space-y-6">
        @csrf
        <input type="hidden" name="service_id" :value="selectedServiceId ?? ''">
        <input type="hidden" name="specialist_id" :value="selectedSpecialistId ?? ''">
        <input type="hidden" name="date" :value="selectedDate ?? ''">
        <input type="hidden" name="start_time" :value="selectedTime ?? ''">

        {{-- Paso 1: Tratamiento --}}
        <section class="editorial-card p-5 sm:p-6">
            <div class="flex items-baseline justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-xs font-semibold border border-[#E5E5E0] text-[#121212]">1</span>
                    <h3 class="text-base font-display font-semibold text-[#121212]">Tratamiento</h3>
                </div>
                <span class="text-xs text-[#57534E]" x-text="selectedService ? selectedService.name : 'Obligatorio'"></span>
            </div>

            <div class="flex flex-wrap gap-2 mb-4">
                <button
                    type="button"
                    @click="activeCategory = 'all'"
                    class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors duration-150"
                    :class="activeCategory === 'all' ? 'border-[#121212] bg-[#121212] text-white' : 'border-[#E5E5E0] bg-white text-[#57534E] hover:text-[#121212]'"
                >
                    Todos
                </button>
                @foreach ($categories as $key => $label)
                    <button
                        type="button"
                        @click="activeCategory = '{{ $key }}'"
                        class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors duration-150"
                        :class="activeCategory === '{{ $key }}' ? 'border-[#121212] bg-[#121212] text-white' : 'border-[#E5E5E0] bg-white text-[#57534E] hover:text-[#121212]'"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @forelse ($services as $service)
                    <button
                        type="button"
                        x-show="activeCategory === 'all' || activeCategory === '{{ $service->category }}'"
                        @click="selectService({{ $service->id }})"
                        class="w-full text-left p-4 rounded-md border transition-colors duration-150"
                        :class="selectedServiceId === {{ $service->id }}
                            ? 'border-[#121212] bg-[#F8F7F4]'
                            : 'border-[#E5E5E0] bg-white hover:border-[#57534E]'"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-sm font-semibold text-[#121212]">{{ $service->name }}</span>
                            <span class="text-sm font-semibold text-[#121212] shrink-0">{{ number_format((float) $service->price, 2, ',', '.') }} €</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-xs text-[#57534E]">
                            <span>{{ $categories[$service->category] ?? $service->category }}</span>
                            <span>{{ $service->duration_minutes }} min</span>
                        </div>
                    </button>
                @empty
                    <p class="text-sm text-[#57534E] col-span-2">No hay tratamientos activos publicados.</p>
                @endforelse
            </div>
        </section>

        {{-- Paso 2: Especialista --}}
        <section class="editorial-card p-5 sm:p-6">
            <div class="flex items-baseline justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-xs font-semibold border border-[#E5E5E0] text-[#121212]">2</span>
                    <h3 class="text-base font-display font-semibold text-[#121212]">Especialista</h3>
                </div>
                <span class="text-xs text-[#57534E]" x-text="selectedSpecialist ? selectedSpecialist.name : 'Obligatorio'"></span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @forelse ($specialists as $specialist)
                    <button
                        type="button"
                        @click="selectSpecialist({{ $specialist->id }})"
                        class="w-full text-left p-4 rounded-md border transition-colors duration-150 flex items-center justify-between gap-3"
                        :class="selectedSpecialistId === {{ $specialist->id }}
                            ? 'border-[#121212] bg-[#F8F7F4]'
                            : 'border-[#E5E5E0] bg-white hover:border-[#57534E]'"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[#121212] truncate">{{ $specialist->name }}</p>
                            <p class="text-xs text-[#57534E] truncate mt-0.5">{{ $specialist->specialty ?: 'Técnica de uñas' }}</p>
                        </div>
                        <span class="w-4 h-4 rounded-full border shrink-0 flex items-center justify-center" :class="selectedSpecialistId === {{ $specialist->id }} ? 'border-[#121212]' : 'border-[#E5E5E0]'">
                            <span class="w-2 h-2 rounded-full" x-show="selectedSpecialistId === {{ $specialist->id }}" style="background-color: var(--brand-color);"></span>
                        </span>
                    </button>
                @empty
                    <p class="text-sm text-[#57534E] col-span-2">No hay especialistas disponibles.</p>
                @endforelse
            </div>
        </section>

        {{-- Paso 3: Fecha y hora --}}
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
                <template x-if="!selectedServiceId || !selectedSpecialistId">
                    <p class="text-sm text-[#57534E] py-3 border border-dashed border-[#E5E5E0] rounded-md px-4">
                        Elige primero tratamiento y especialista para ver franjas libres.
                    </p>
                </template>
                <template x-if="selectedServiceId && selectedSpecialistId && loadingSlots">
                    <p class="text-sm text-[#57534E] py-3">Consultando disponibilidad...</p>
                </template>
                <template x-if="selectedServiceId && selectedSpecialistId && !loadingSlots && slots.length === 0">
                    <p class="text-sm text-[#B45309] bg-[#B45309]/10 border border-[#B45309]/20 rounded-md px-4 py-3">
                        No quedan horas disponibles para esta fecha. Selecciona otro día.
                    </p>
                </template>
                <div class="grid grid-cols-3 sm:grid-cols-5 gap-2" x-show="selectedServiceId && selectedSpecialistId && !loadingSlots && slots.length > 0">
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

        {{-- Paso 4: Datos --}}
        <section class="editorial-card p-5 sm:p-6">
            <div class="flex items-center gap-2.5 mb-4">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-xs font-semibold border border-[#E5E5E0] text-[#121212]">4</span>
                <h3 class="text-base font-display font-semibold text-[#121212]">Tus datos</h3>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="customer_name" class="block text-xs font-medium text-[#121212] mb-1.5">Nombre y apellidos</label>
                    <input id="customer_name" name="customer_name" type="text" required value="{{ old('customer_name') }}" placeholder="Ej. Laura Puig" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div>
                    <label for="customer_phone" class="block text-xs font-medium text-[#121212] mb-1.5">Teléfono móvil</label>
                    <input id="customer_phone" name="customer_phone" type="tel" required value="{{ old('customer_phone') }}" placeholder="Ej. 600 123 456" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label for="customer_email" class="block text-xs font-medium text-[#121212] mb-1.5">Correo electrónico (opcional)</label>
                    <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" placeholder="nombre@correo.com" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label for="notes" class="block text-xs font-medium text-[#121212] mb-1.5">Indicaciones del tratamiento (opcional)</label>
                    <textarea id="notes" name="notes" rows="2" placeholder="Retirada previa de semipermanente o referencia de diseño" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="mt-6 hidden sm:flex items-center justify-between gap-4 pt-5 border-t border-[#E5E5E0]">
                <div class="text-xs text-[#57534E]">
                    <template x-if="selectedService && selectedTime">
                        <span><strong class="text-[#121212]" x-text="selectedService.name"></strong> · <span x-text="selectedDate"></span> <strong class="text-[#121212]" x-text="selectedTime"></strong> · <span x-text="selectedService.price + ' €'"></span></span>
                    </template>
                    <template x-if="!selectedService || !selectedTime">
                        <span>Completa los pasos anteriores para confirmar.</span>
                    </template>
                </div>
                <button type="submit" :disabled="!canSubmit" class="btn-brand px-6 py-3 rounded-md text-sm font-semibold disabled:opacity-40 disabled:cursor-not-allowed">
                    Confirmar cita
                </button>
            </div>
        </section>

        <div class="sm:hidden fixed inset-x-0 bottom-0 z-30 bg-white border-t border-[#E5E5E0] px-4 py-3">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-[#121212] truncate" x-text="selectedService ? selectedService.name : 'Selecciona tratamiento'"></p>
                    <p class="text-[11px] text-[#57534E] truncate" x-text="selectedTime ? (selectedDate + ' · ' + selectedTime + ' · ' + (selectedService?.price ?? '') + ' €') : 'Elige especialista y hora'"></p>
                </div>
                <button type="submit" :disabled="!canSubmit" class="btn-brand px-5 py-2.5 rounded-md text-sm font-semibold shrink-0 disabled:opacity-40">
                    Confirmar
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function nailsBookingFlow(config) {
    return {
        services: config.services,
        specialists: config.specialists,
        slotsUrl: config.slotsUrl,
        activeCategory: 'all',
        selectedServiceId: config.initialServiceId,
        selectedSpecialistId: config.initialSpecialistId,
        selectedDate: config.initialDate,
        selectedTime: config.initialTime,
        slots: [],
        loadingSlots: false,

        get selectedService() {
            return this.services.find(s => s.id === this.selectedServiceId) || null;
        },
        get selectedSpecialist() {
            return this.specialists.find(s => s.id === this.selectedSpecialistId) || null;
        },
        get canSubmit() {
            return Boolean(this.selectedServiceId && this.selectedSpecialistId && this.selectedDate && this.selectedTime);
        },
        init() {
            if (this.selectedServiceId && this.selectedSpecialistId && this.selectedDate) {
                this.fetchSlots();
            }
        },
        selectService(id) {
            this.selectedServiceId = id;
            this.selectedTime = null;
            this.fetchSlots();
        },
        selectSpecialist(id) {
            this.selectedSpecialistId = id;
            this.selectedTime = null;
            this.fetchSlots();
        },
        selectDate(date) {
            this.selectedDate = date;
            this.selectedTime = null;
            this.fetchSlots();
        },
        async fetchSlots() {
            if (!this.selectedServiceId || !this.selectedSpecialistId || !this.selectedDate) {
                this.slots = [];
                return;
            }
            this.loadingSlots = true;
            try {
                const params = new URLSearchParams({
                    service_id: this.selectedServiceId,
                    specialist_id: this.selectedSpecialistId,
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
