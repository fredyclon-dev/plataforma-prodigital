@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', 'Carta y reservas · ' . $tenant->name)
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
                    <p class="text-xs text-[#57534E] truncate">Carta digital QR y reserva de mesa</p>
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
    $menuData = $categories->map(fn ($cat) => [
        'id' => $cat->id,
        'name' => $cat->name,
        'dishes' => $cat->dishes->map(fn ($d) => [
            'id' => $d->id,
            'name' => $d->name,
            'description' => $d->description,
            'price' => number_format((float) $d->price, 2, ',', '.'),
            'allergens' => $d->allergens ?? [],
            'is_vegetarian' => (bool) $d->is_vegetarian,
            'is_gluten_free' => (bool) $d->is_gluten_free,
        ])->values(),
    ])->values();
@endphp

<div
    class="max-w-3xl mx-auto px-4 sm:px-6 py-8 pb-16"
    x-data="restaurantExperience({
        categories: @js($menuData),
        allergenLabels: @js($allergens),
        slotsUrl: @js(route('public.restaurante.slots', ['tenant' => $tenant->slug])),
        initialTab: @js($errors->any() ? 'reservar' : 'carta'),
        initialDate: @js(old('date', $dates[0]['value'] ?? now()->format('Y-m-d'))),
        initialPartySize: @js((int) old('party_size', 2)),
        initialZone: @js(old('zone_preference', 'indiferente')),
        initialTime: @js(old('time_slot')),
    })"
    x-init="init()"
>
    {{-- Navegación principal Carta / Reservar Mesa --}}
    <div class="flex items-center gap-2 border-b border-[#E5E5E0] mb-8">
        <button
            type="button"
            @click="tab = 'carta'"
            class="px-4 py-3 text-sm font-semibold border-b-2 transition-colors duration-150 -mb-px"
            :class="tab === 'carta' ? 'border-[#121212] text-[#121212]' : 'border-transparent text-[#57534E] hover:text-[#121212]'"
        >
            Carta digital
        </button>
        <button
            type="button"
            @click="tab = 'reservar'; fetchSlots()"
            class="px-4 py-3 text-sm font-semibold border-b-2 transition-colors duration-150 -mb-px"
            :class="tab === 'reservar' ? 'border-[#121212] text-[#121212]' : 'border-transparent text-[#57534E] hover:text-[#121212]'"
        >
            Reservar mesa
        </button>
    </div>

    {{-- TAB 1: CARTA DIGITAL --}}
    <div x-show="tab === 'carta'" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#57534E] mb-1">Cocina y mercado</p>
                <h2 class="text-2xl sm:text-3xl font-display font-bold text-[#121212]">Carta de {{ $tenant->name }}</h2>
            </div>
            <button
                type="button"
                @click="tab = 'reservar'; fetchSlots()"
                class="btn-brand px-4 py-2.5 rounded-md text-xs font-semibold self-start sm:self-auto"
            >
                Reservar mesa
            </button>
        </div>

        {{-- Filtros de categoría y dieta/alérgenos --}}
        <div class="editorial-card p-4 sm:p-5 space-y-4">
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    @click="selectedCategoryId = 'all'"
                    class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors duration-150"
                    :class="selectedCategoryId === 'all' ? 'border-[#121212] bg-[#121212] text-white' : 'border-[#E5E5E0] bg-white text-[#57534E]'"
                >
                    Toda la carta
                </button>
                @foreach ($categories as $category)
                    <button
                        type="button"
                        @click="selectedCategoryId = {{ $category->id }}"
                        class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors duration-150"
                        :class="selectedCategoryId === {{ $category->id }} ? 'border-[#121212] bg-[#121212] text-white' : 'border-[#E5E5E0] bg-white text-[#57534E]'"
                    >
                        {{ $category->name }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-[#E5E5E0]">
                <span class="text-xs font-medium text-[#57534E] mr-1">Filtrar dieta:</span>
                <button
                    type="button"
                    @click="onlyVegetarian = !onlyVegetarian"
                    class="px-2.5 py-1 rounded-md border text-xs font-medium transition-colors duration-150"
                    :class="onlyVegetarian ? 'border-[#15803D] bg-[#15803D]/10 text-[#15803D]' : 'border-[#E5E5E0] bg-white text-[#57534E]'"
                >
                    Solo vegetarianos
                </button>
                <button
                    type="button"
                    @click="onlyGlutenFree = !onlyGlutenFree"
                    class="px-2.5 py-1 rounded-md border text-xs font-medium transition-colors duration-150"
                    :class="onlyGlutenFree ? 'border-[#15803D] bg-[#15803D]/10 text-[#15803D]' : 'border-[#E5E5E0] bg-white text-[#57534E]'"
                >
                    Sin gluten
                </button>
            </div>

            <div class="pt-3 border-t border-[#E5E5E0]">
                <p class="text-xs font-medium text-[#57534E] mb-2">Ocultar platos que contengan:</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach (['gluten', 'lacteos', 'huevo', 'frutos_secos', 'pescado', 'crustaceos', 'soja', 'sulfitos'] as $allergenKey)
                        <button
                            type="button"
                            @click="toggleAllergen('{{ $allergenKey }}')"
                            class="px-2.5 py-1 rounded-md border text-[11px] font-medium transition-colors duration-150"
                            :class="excludedAllergens.includes('{{ $allergenKey }}')
                                ? 'border-[#B91C1C] bg-[#B91C1C]/10 text-[#B91C1C]'
                                : 'border-[#E5E5E0] bg-white text-[#57534E] hover:border-[#121212]'"
                        >
                            Sin {{ strtolower($allergens[$allergenKey] ?? $allergenKey) }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Listado de platos por categoría (SSR Blade + filtrado instantáneo Alpine.js) --}}
        @foreach ($categories as $category)
            @if ($category->dishes->isNotEmpty())
                <section
                    class="editorial-card p-5 sm:p-6"
                    x-show="categoryVisible({{ $category->id }})"
                >
                    <h3 class="text-lg font-display font-bold text-[#121212] pb-3 border-b border-[#E5E5E0]">{{ $category->name }}</h3>
                    <div class="divide-y divide-[#E5E5E0]">
                        @foreach ($category->dishes as $dish)
                            <article
                                class="py-4 first:pt-4 last:pb-0"
                                x-show="dishVisible({{ $dish->id }})"
                            >
                                <div class="flex items-baseline justify-between gap-4">
                                    <h4 class="text-sm font-semibold text-[#121212]">{{ $dish->name }}</h4>
                                    <span class="text-sm font-display font-bold text-[#121212] shrink-0">{{ number_format((float) $dish->price, 2, ',', '.') }} €</span>
                                </div>
                                @if ($dish->description)
                                    <p class="mt-1 text-xs text-[#57534E] leading-relaxed">{{ $dish->description }}</p>
                                @endif
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @if ($dish->is_vegetarian)
                                        <span class="px-2 py-0.5 rounded bg-[#15803D]/10 text-[#15803D] text-[11px] font-medium">Vegetariano</span>
                                    @endif
                                    @if ($dish->is_gluten_free)
                                        <span class="px-2 py-0.5 rounded bg-[#15803D]/10 text-[#15803D] text-[11px] font-medium">Sin gluten</span>
                                    @endif
                                    @foreach (($dish->allergens ?? []) as $code)
                                        <span class="px-2 py-0.5 rounded bg-[#F8F7F4] border border-[#E5E5E0] text-[#57534E] text-[11px]">Contiene {{ $allergens[$code] ?? $code }}</span>
                                    @endforeach
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach

        <div x-show="filteredCategories.length === 0" x-cloak class="editorial-card p-6 text-sm text-[#57534E]">
            No hay platos que coincidan con los filtros de alérgenos seleccionados.
        </div>
    </div>

    {{-- TAB 2: RESERVA DE MESA --}}
    <div x-show="tab === 'reservar'" class="space-y-6">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#57534E] mb-1">Confirmación inmediata</p>
            <h2 class="text-2xl sm:text-3xl font-display font-bold text-[#121212]">Reservar mesa en {{ $tenant->name }}</h2>
        </div>

        @if ($errors->any())
            <div class="rounded-md border border-[#B91C1C]/30 bg-[#B91C1C]/10 px-4 py-3 text-sm text-[#B91C1C]">
                <p class="font-semibold mb-1">Revisa los datos de tu reserva</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('public.restaurante.store', ['tenant' => $tenant->slug]) }}" class="space-y-6">
            @csrf
            <input type="hidden" name="date" :value="selectedDate">
            <input type="hidden" name="time_slot" :value="selectedTime ?? ''">
            <input type="hidden" name="party_size" :value="partySize">
            <input type="hidden" name="zone_preference" :value="zonePreference">

            <section class="editorial-card p-5 sm:p-6 space-y-5">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[#57534E] mb-2">1. Comensales</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ([1, 2, 3, 4, 5, 6, 8, 10] as $size)
                            <button
                                type="button"
                                @click="partySize = {{ $size }}; selectedTime = null; fetchSlots()"
                                class="w-11 h-10 rounded-md border text-sm font-semibold transition-colors duration-150"
                                :class="partySize === {{ $size }} ? 'border-[#121212] bg-[#121212] text-white' : 'border-[#E5E5E0] bg-white text-[#121212] hover:border-[#57534E]'"
                            >
                                {{ $size }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[#57534E] mb-2">2. Zona preferida</p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach ($zonePreferences as $zoneKey => $zoneLabel)
                            <button
                                type="button"
                                @click="zonePreference = '{{ $zoneKey }}'; selectedTime = null; fetchSlots()"
                                class="py-2.5 px-3 rounded-md border text-xs sm:text-sm font-medium transition-colors duration-150"
                                :class="zonePreference === '{{ $zoneKey }}' ? 'border-[#121212] bg-[#F8F7F4] text-[#121212] font-semibold' : 'border-[#E5E5E0] bg-white text-[#57534E]'"
                            >
                                {{ $zoneLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[#57534E] mb-2">3. Fecha y turno</p>
                    <div class="flex gap-2 overflow-x-auto pb-2 -mx-1 px-1 mb-4">
                        @foreach ($dates as $day)
                            <button
                                type="button"
                                @click="selectedDate = '{{ $day['value'] }}'; selectedTime = null; fetchSlots()"
                                class="shrink-0 w-16 py-2.5 px-2 rounded-md border text-center transition-colors duration-150"
                                :class="selectedDate === '{{ $day['value'] }}'
                                    ? 'border-[#121212] bg-[#121212] text-white'
                                    : 'border-[#E5E5E0] bg-white text-[#121212] hover:border-[#57534E]'"
                            >
                                <span class="block text-[11px] uppercase opacity-75">{{ $day['day_name'] }}</span>
                                <span class="block text-base font-display font-bold leading-tight mt-0.5">{{ $day['day_num'] }}</span>
                                <span class="block text-[11px] opacity-75">{{ $day['month'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <template x-if="loadingSlots">
                        <p class="text-sm text-[#57534E]">Consultando mesas libres...</p>
                    </template>
                    <template x-if="!loadingSlots && slots.length === 0">
                        <p class="text-sm text-[#B45309] bg-[#B45309]/10 border border-[#B45309]/20 rounded-md px-4 py-3">
                            No hay disponibilidad para ese tamaño de grupo y zona. Prueba con zona indiferente u otro día.
                        </p>
                    </template>
                    <div class="grid grid-cols-3 sm:grid-cols-5 gap-2" x-show="!loadingSlots && slots.length > 0">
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

            <section class="editorial-card p-5 sm:p-6">
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[#57534E] mb-4">4. Datos de contacto</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="customer_name" class="block text-xs font-medium text-[#121212] mb-1.5">Nombre y apellidos</label>
                        <input id="customer_name" name="customer_name" type="text" required value="{{ old('customer_name') }}" placeholder="Ej. Elena Vidal" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                    </div>
                    <div>
                        <label for="customer_phone" class="block text-xs font-medium text-[#121212] mb-1.5">Teléfono móvil</label>
                        <input id="customer_phone" name="customer_phone" type="tel" required value="{{ old('customer_phone') }}" placeholder="Ej. 600 980 120" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="customer_email" class="block text-xs font-medium text-[#121212] mb-1.5">Correo electrónico (opcional)</label>
                        <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" placeholder="nombre@correo.com" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="block text-xs font-medium text-[#121212] mb-1.5">Alergias o peticiones (opcional)</label>
                        <textarea id="notes" name="notes" rows="2" placeholder="Trona, alergias alimentarias o celebración" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="mt-6 pt-5 border-t border-[#E5E5E0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <span class="text-xs text-[#57534E]" x-text="selectedTime ? (partySize + ' personas · ' + selectedDate + ' · ' + selectedTime) : 'Elige un turno disponible para confirmar.'"></span>
                    <button type="submit" :disabled="!selectedTime" class="btn-brand px-6 py-3 rounded-md text-sm font-semibold disabled:opacity-40 disabled:cursor-not-allowed">
                        Confirmar mesa
                    </button>
                </div>
            </section>
        </form>
    </div>
</div>

<script>
function restaurantExperience(config) {
    return {
        tab: config.initialTab,
        categories: config.categories,
        allergenLabels: config.allergenLabels,
        slotsUrl: config.slotsUrl,
        selectedCategoryId: 'all',
        onlyVegetarian: false,
        onlyGlutenFree: false,
        excludedAllergens: [],

        selectedDate: config.initialDate,
        partySize: config.initialPartySize,
        zonePreference: config.initialZone,
        selectedTime: config.initialTime,
        slots: [],
        loadingSlots: false,

        init() {
            if (this.tab === 'reservar') {
                this.fetchSlots();
            }
        },

        toggleAllergen(code) {
            if (this.excludedAllergens.includes(code)) {
                this.excludedAllergens = this.excludedAllergens.filter(item => item !== code);
            } else {
                this.excludedAllergens.push(code);
            }
        },

        categoryVisible(categoryId) {
            return this.filteredCategories.some(cat => cat.id === categoryId);
        },

        dishVisible(dishId) {
            return this.filteredCategories.some(cat => cat.dishes.some(d => d.id === dishId));
        },

        get filteredCategories() {
            return this.categories
                .filter(cat => this.selectedCategoryId === 'all' || cat.id === this.selectedCategoryId)
                .map(cat => ({
                    ...cat,
                    dishes: cat.dishes.filter(dish => {
                        if (this.onlyVegetarian && !dish.is_vegetarian) return false;
                        if (this.onlyGlutenFree && !dish.is_gluten_free) return false;
                        if (this.excludedAllergens.some(a => (dish.allergens || []).includes(a))) return false;
                        return true;
                    }),
                }))
                .filter(cat => cat.dishes.length > 0);
        },

        async fetchSlots() {
            this.loadingSlots = true;
            try {
                const params = new URLSearchParams({
                    date: this.selectedDate,
                    party_size: this.partySize,
                    zone_preference: this.zonePreference,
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
