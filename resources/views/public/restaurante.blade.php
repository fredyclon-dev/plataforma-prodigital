@extends('layouts.restaurant', ['tenant' => $tenant])

@section('title', $tenant->name . ' · Carta digital QR y reserva de mesa')
@section('description', $tenant->hero_subtitle ?: 'Consulta la carta digital con filtros de alérgenos y reserva tu mesa online en ' . $tenant->name . '.')

@section('header')
    <header class="sticky top-0 z-30 bg-charcoal-900/95 backdrop-blur border-b border-white/10">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="#inicio" class="flex items-center gap-3 min-w-0">
                @if ($tenant->logo_path)
                    <img
                        src="{{ asset('storage/' . $tenant->logo_path) }}"
                        alt="{{ $tenant->name }}"
                        class="w-10 h-10 rounded-xl object-cover border border-gold-500/40 shrink-0"
                    >
                @else
                    @php
                        $brandMonogram = strtoupper(collect(explode(' ', trim($tenant->name)))->filter()->take(2)->map(fn ($p) => substr($p, 0, 1))->implode(''));
                    @endphp
                    <span
                        class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-restaurant-editorial font-bold text-base border border-white/15 shadow-sm"
                        style="background-color: var(--brand-color); color: var(--brand-ink);"
                        aria-hidden="true"
                    >
                        {{ $brandMonogram ?: 'R' }}
                    </span>
                @endif
                <div class="min-w-0">
                    <span class="font-restaurant-editorial font-bold text-bone-50 text-lg sm:text-xl leading-none block truncate">{{ $tenant->name }}</span>
                    @if ($tenant->address)
                        <span class="text-[11px] text-gold-400 font-medium tracking-wide block truncate mt-1">{{ $tenant->address }}</span>
                    @endif
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-xs font-semibold uppercase tracking-[0.08em] text-bone-200/80">
                <a href="#carta" class="hover:text-gold-300 transition-colors duration-150">Carta digital</a>
                @if (! empty($galleryImages))
                    <a href="#galeria" class="hover:text-gold-300 transition-colors duration-150">Galería</a>
                @endif
                <a href="#reservar" class="hover:text-gold-300 transition-colors duration-150">Reservar mesa</a>
                <a href="#contacto" class="hover:text-gold-300 transition-colors duration-150">Contacto</a>
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                <a
                    href="#carta"
                    class="hidden sm:inline-flex items-center gap-1.5 border border-gold-500/40 bg-white/10 hover:bg-white/15 text-gold-300 font-semibold text-xs px-3.5 py-2 rounded-xl transition-colors duration-150"
                >
                    Carta QR
                </a>
                <a
                    href="#reservar"
                    class="restaurant-btn-primary inline-flex items-center gap-1.5 font-bold text-xs sm:text-sm px-4 py-2 rounded-xl shadow-sm"
                >
                    Reservar mesa
                </a>
            </div>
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
            'description' => (string) ($d->description ?? ''),
            'photo_url' => $d->photo_path ? asset('storage/' . $d->photo_path) : null,
            'price' => number_format((float) $d->price, 2, ',', '.'),
            'allergens' => $d->allergens ?? [],
            'is_vegetarian' => (bool) $d->is_vegetarian,
            'is_gluten_free' => (bool) $d->is_gluten_free,
        ])->values(),
    ])->values();

    $totalDishes = $categories->sum(fn ($c) => $c->dishes->count());
    $activeCategoriesCount = $categories->filter(fn ($c) => $c->dishes->isNotEmpty())->count();
    $featuredDish = $categories->flatMap(fn ($c) => $c->dishes)->first();

    $heroTitle = $tenant->hero_title ?: ('Cocina de temporada y mesa reservada en ' . $tenant->name);
    $heroSubtitle = $tenant->hero_subtitle ?: 'Consulta nuestra carta digital al instante con filtros de alérgenos y reserva tu mesa online sin esperas.';
    $openingHours = $tenant->opening_hours ?: 'Comidas 13:00 – 15:30 · Cenas 20:00 – 22:30';
@endphp

<div
    x-data="restaurantSiteExperience({
        categories: @js($menuData),
        allergenLabels: @js($allergens),
        zoneLabels: @js($zonePreferences),
        slotsUrl: @js(route('public.restaurante.slots', ['tenant' => $tenant->slug])),
        initialDate: @js(old('date', $dates[0]['value'] ?? now()->format('Y-m-d'))),
        initialPartySize: @js((int) old('party_size', 2)),
        initialZone: @js(old('zone_preference', 'indiferente')),
        initialTime: @js(old('time_slot')),
        hasValidationErrors: @js($errors->any()),
    })"
    x-init="init()"
    class="pb-20 sm:pb-0"
>
    {{-- 1. PORTADA / HERO --}}
    <section id="inicio" class="relative overflow-hidden bg-charcoal-900 text-bone-50 border-b border-gold-500/20">
        <div class="absolute inset-0 ember-grid opacity-80 pointer-events-none" aria-hidden="true"></div>

        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 lg:py-20">
            <div class="grid lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                <div class="lg:col-span-7 text-left">
                    <div class="flex flex-wrap items-center gap-2 mb-5">
                        <span class="inline-flex items-center gap-2 rounded-full border border-gold-500/35 bg-gold-500/15 px-3.5 py-1.5 text-xs font-semibold text-gold-300">
                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: var(--brand-color);"></span>
                            <span>{{ $openingHours }}</span>
                        </span>
                        <span
                            x-show="tableLabel"
                            x-cloak
                            class="inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-white/15 px-3 py-1.5 text-xs font-bold text-white"
                            x-text="tableLabel"
                        ></span>
                    </div>

                    <h1 class="font-restaurant-editorial text-3xl sm:text-5xl font-bold tracking-tight leading-[1.1] text-white">
                        {{ $heroTitle }}
                    </h1>

                    <p class="mt-4 text-bone-200/85 text-sm sm:text-base leading-relaxed max-w-xl">
                        {{ $heroSubtitle }}
                    </p>

                    <div class="mt-7 flex flex-col sm:flex-row gap-3">
                        <a
                            href="#carta"
                            class="restaurant-btn-primary inline-flex items-center justify-center gap-2 font-bold text-sm sm:text-base px-6 py-3.5 rounded-xl shadow-sm"
                        >
                            Ver carta digital
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/>
                            </svg>
                        </a>
                        <a
                            href="#reservar"
                            class="inline-flex items-center justify-center gap-2 border border-white/20 bg-white/10 hover:bg-white/15 text-white font-semibold text-sm sm:text-base px-6 py-3.5 rounded-xl transition-colors duration-150"
                        >
                            Reservar mesa ahora
                        </a>
                    </div>
                </div>

                {{-- Imagen principal del restaurante o marcador neutral --}}
                <div class="lg:col-span-5">
                    @if ($tenant->hero_image_path)
                        <div class="relative rounded-3xl overflow-hidden border border-gold-500/35 bg-charcoal-950 aspect-[4/3] shadow-xl">
                            <img
                                src="{{ asset('storage/' . $tenant->hero_image_path) }}"
                                alt="{{ $tenant->name }}"
                                class="w-full h-full object-cover"
                            >
                            @if ($featuredDish)
                                <div class="absolute inset-x-4 bottom-4 bg-charcoal-950/90 backdrop-blur rounded-2xl p-3.5 border border-gold-500/35 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-gold-400">En carta hoy</p>
                                        <p class="font-semibold text-sm text-white truncate">{{ $featuredDish->name }}</p>
                                    </div>
                                    <span class="font-restaurant-editorial text-xl font-bold text-gold-400 shrink-0">{{ number_format((float) $featuredDish->price, 2, ',', '.') }} €</span>
                                </div>
                            @endif
                        </div>
                    @else
                        {{-- TODO: imagen pendiente (subir imagen principal de portada desde /app/{slug}/profile) --}}
                        <div class="rounded-3xl border border-gold-500/30 bg-charcoal-950/90 aspect-[4/3] p-6 sm:p-8 flex flex-col justify-between relative overflow-hidden shadow-xl">
                            <div class="absolute inset-0 ember-grid opacity-70 pointer-events-none" aria-hidden="true"></div>
                            <div class="relative flex items-center justify-between gap-3">
                                <span class="text-[11px] font-semibold uppercase tracking-[0.16em] text-gold-400">Carta digital QR · Reservas</span>
                                <span
                                    class="w-9 h-9 rounded-xl flex items-center justify-center border border-white/15 shrink-0"
                                    style="background-color: var(--brand-color); color: var(--brand-ink);"
                                    aria-hidden="true"
                                >
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
                                    </svg>
                                </span>
                            </div>

                            <div class="relative space-y-4">
                                <div>
                                    <p class="font-restaurant-editorial text-2xl sm:text-3xl font-bold text-white">{{ $tenant->name }}</p>
                                    <p class="mt-1 text-xs text-bone-200/75">
                                        {{ $tenant->address ?: 'Carta actualizada en tiempo real · Confirmación de mesa inmediata' }}
                                    </p>
                                </div>

                                @if ($featuredDish)
                                    <div class="bg-charcoal-800/90 rounded-2xl p-3.5 border border-white/10 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-gold-400">Sugerencia en carta</p>
                                            <p class="font-semibold text-sm text-white truncate">{{ $featuredDish->name }}</p>
                                        </div>
                                        <span class="font-restaurant-editorial text-xl font-bold text-gold-400 shrink-0">{{ number_format((float) $featuredDish->price, 2, ',', '.') }} €</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Franja de confianza editorial --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-10 pt-8 border-t border-white/10">
                <div class="bg-charcoal-950/65 border border-white/10 rounded-xl p-3.5">
                    <p class="font-restaurant-editorial text-xl sm:text-2xl font-bold text-white">{{ $totalDishes }}</p>
                    <p class="text-xs text-bone-200/70 mt-0.5">Platos disponibles hoy</p>
                </div>
                <div class="bg-charcoal-950/65 border border-white/10 rounded-xl p-3.5">
                    <p class="font-restaurant-editorial text-xl sm:text-2xl font-bold text-white">{{ $activeCategoriesCount }}</p>
                    <p class="text-xs text-bone-200/70 mt-0.5">Secciones de carta</p>
                </div>
                <div class="bg-charcoal-950/65 border border-white/10 rounded-xl p-3.5">
                    <p class="font-restaurant-editorial text-xl sm:text-2xl font-bold text-gold-400">Alérgenos UE</p>
                    <p class="text-xs text-bone-200/70 mt-0.5">Filtros en vivo desde QR</p>
                </div>
                <div class="bg-charcoal-950/65 border border-white/10 rounded-xl p-3.5">
                    <p class="font-restaurant-editorial text-xl sm:text-2xl font-bold text-white">Sala y terraza</p>
                    <p class="text-xs text-bone-200/70 mt-0.5">Confirmación inmediata</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. CARTA DIGITAL QR (optimizada para móvil y filtros rápidos) --}}
    <section id="carta" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-gold-600">Carta digital QR</p>
                <h2 class="font-restaurant-editorial text-3xl sm:text-4xl font-bold text-charcoal-900 mt-1">Nuestra carta de temporada</h2>
            </div>
            <a
                href="#reservar"
                class="inline-flex items-center gap-2 bg-charcoal-900 hover:bg-charcoal-800 text-gold-300 font-semibold text-xs sm:text-sm px-4 py-2.5 rounded-xl transition-colors duration-150 self-start md:self-auto"
            >
                Reservar mesa para esta carta
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                </svg>
            </a>
        </div>

        {{-- Panel de categorías, buscador y filtros de alérgenos --}}
        <div class="bg-white rounded-3xl border border-bone-200 p-4 sm:p-5 shadow-sm mb-6 space-y-4">
            {{-- Pestañas de categorías (scroll horizontal limpio en móvil) --}}
            <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1" role="tablist" aria-label="Categorías de la carta">
                <button
                    type="button"
                    @click="selectedCategoryId = 'all'"
                    class="shrink-0 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-colors duration-150 border"
                    :class="selectedCategoryId === 'all' ? 'bg-charcoal-900 border-charcoal-900 text-gold-300' : 'bg-bone-50 border-bone-200 text-charcoal-700 hover:bg-bone-100'"
                >
                    Toda la carta ({{ $totalDishes }})
                </button>
                @foreach ($categories as $category)
                    @if ($category->dishes->isNotEmpty())
                        <button
                            type="button"
                            @click="selectedCategoryId = {{ $category->id }}"
                            class="shrink-0 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-colors duration-150 border"
                            :class="selectedCategoryId === {{ $category->id }} ? 'bg-charcoal-900 border-charcoal-900 text-gold-300' : 'bg-bone-50 border-bone-200 text-charcoal-700 hover:bg-bone-100'"
                        >
                            {{ $category->name }} ({{ $category->dishes->count() }})
                        </button>
                    @endif
                @endforeach
            </div>

            {{-- Buscador + Filtros dietéticos --}}
            <div class="pt-3 border-t border-bone-100 space-y-3">
                <div class="grid sm:grid-cols-12 gap-3 items-center">
                    <div class="sm:col-span-5 relative">
                        <svg class="w-4 h-4 text-charcoal-700/60 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input
                            type="search"
                            x-model.debounce.150ms="searchQuery"
                            placeholder="Buscar plato o ingrediente..."
                            aria-label="Buscar plato o ingrediente"
                            class="w-full rounded-xl bg-bone-50 border border-bone-200 pl-10 pr-3.5 py-2 text-sm text-charcoal-900 placeholder-charcoal-700/50 focus:border-gold-600 focus:outline-none"
                        >
                    </div>

                    <div class="sm:col-span-7 flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="onlyVegetarian = !onlyVegetarian"
                            class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl border transition-colors duration-150"
                            :class="onlyVegetarian ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-bone-200 bg-bone-50 text-charcoal-900 hover:border-emerald-600'"
                        >
                            Solo vegetarianos
                        </button>
                        <button
                            type="button"
                            @click="onlyGlutenFree = !onlyGlutenFree"
                            class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl border transition-colors duration-150"
                            :class="onlyGlutenFree ? 'border-gold-600 bg-gold-500 text-charcoal-950' : 'border-bone-200 bg-bone-50 text-charcoal-900 hover:border-gold-500'"
                        >
                            Sin gluten
                        </button>
                        <button
                            type="button"
                            x-show="hasActiveFilters"
                            x-cloak
                            @click="resetFilters()"
                            class="text-xs font-bold text-gold-600 hover:underline px-2 py-1"
                        >
                            Limpiar filtros
                        </button>
                    </div>
                </div>

                {{-- Exclusión rápida de alérgenos --}}
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="font-bold text-charcoal-700/75 mr-1">Ocultar alérgenos:</span>
                    @foreach (['gluten', 'lacteos', 'huevo', 'frutos_secos', 'pescado', 'crustaceos', 'moluscos', 'sulfitos'] as $allergenKey)
                        <button
                            type="button"
                            @click="toggleAllergen('{{ $allergenKey }}')"
                            class="px-2.5 py-1 rounded-full border font-semibold transition-colors duration-150"
                            :class="excludedAllergens.includes('{{ $allergenKey }}')
                                ? 'border-charcoal-900 bg-charcoal-900 text-gold-300'
                                : 'border-bone-200 bg-bone-50 text-charcoal-700 hover:border-charcoal-900'"
                        >
                            Sin {{ strtolower($allergens[$allergenKey] ?? $allergenKey) }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Contador dinámico --}}
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-charcoal-700/75 mb-5 px-1">
            <p x-text="visibleDishesCount === 1 ? '1 plato disponible con tus filtros' : (visibleDishesCount + ' platos disponibles en carta')"></p>
            <p>IVA incluido · Información de alérgenos conforme al Reglamento UE 1169/2011</p>
        </div>

        {{-- Listado de platos por categoría (SSR Blade + filtrado instantáneo Alpine.js) --}}
        <div class="space-y-10" aria-live="polite">
            @forelse ($categories as $category)
                @if ($category->dishes->isNotEmpty())
                    <div x-show="categoryVisible({{ $category->id }})">
                        <div class="flex items-center gap-3 mb-4">
                            <h3 class="font-restaurant-editorial text-2xl sm:text-3xl font-bold text-charcoal-900">{{ $category->name }}</h3>
                            <span class="h-px flex-1 bg-bone-200"></span>
                            <span class="text-xs font-bold text-gold-600" x-text="categoryVisibleCount({{ $category->id }})">{{ $category->dishes->count() }}</span>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4">
                            @foreach ($category->dishes as $dish)
                                <article
                                    x-show="dishVisible({{ $dish->id }})"
                                    class="bg-white rounded-2xl border border-bone-200 p-4 sm:p-5 shadow-sm hover:border-gold-500/70 transition-colors duration-150 flex flex-col justify-between gap-3"
                                >
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-start justify-between gap-3">
                                                <h4 class="font-bold text-charcoal-900 text-base leading-snug">{{ $dish->name }}</h4>
                                                <span class="font-restaurant-editorial text-xl font-bold text-gold-600 shrink-0 leading-none">
                                                    {{ number_format((float) $dish->price, 2, ',', '.') }} €
                                                </span>
                                            </div>
                                            @if ($dish->description)
                                                <p class="text-xs sm:text-sm text-charcoal-700/80 mt-1.5 leading-relaxed">{{ $dish->description }}</p>
                                            @endif
                                        </div>

                                        @if ($dish->photo_path)
                                            <img
                                                src="{{ asset('storage/' . $dish->photo_path) }}"
                                                alt="{{ $dish->name }}"
                                                loading="lazy"
                                                class="w-20 h-20 rounded-xl object-cover border border-bone-200 shrink-0"
                                            >
                                        @else
                                            {{-- TODO: imagen pendiente (opcional: subir foto del plato desde /app/{slug}/restaurant-dishes) --}}
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5 pt-2.5 border-t border-bone-100">
                                        @if ($dish->is_vegetarian)
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                Vegetariano
                                            </span>
                                        @endif
                                        @if ($dish->is_gluten_free)
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200">
                                                Sin gluten
                                            </span>
                                        @endif
                                        @forelse (($dish->allergens ?? []) as $code)
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-bone-100 text-charcoal-700 border border-bone-200">
                                                Contiene {{ $allergens[$code] ?? $code }}
                                            </span>
                                        @empty
                                            <span class="text-[10px] font-semibold text-emerald-700">
                                                Sin alérgenos declarados
                                            </span>
                                        @endforelse
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif
            @empty
                <div class="bg-white border border-bone-200 rounded-3xl p-8 text-center">
                    <p class="text-sm text-charcoal-700">No hay platos publicados en la carta en este momento.</p>
                </div>
            @endforelse
        </div>

        <div x-show="filteredCategories.length === 0" x-cloak class="bg-white border border-bone-200 rounded-3xl p-8 text-center mt-4">
            <p class="font-restaurant-editorial text-2xl font-bold text-charcoal-900">No hay platos con esa combinación de filtros</p>
            <p class="text-sm text-charcoal-700/75 mt-1">Desactiva algún alérgeno o limpia los filtros para ver toda la carta.</p>
        </div>
    </section>

    {{-- 3. GALERÍA OPCIONAL (solo visible si el restaurante ha subido fotos) --}}
    @if (! empty($galleryImages))
        <section id="galeria" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 pb-12 sm:pb-16">
            <div class="mb-8">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-gold-600">El espacio y la cocina</p>
                <h2 class="font-restaurant-editorial text-3xl sm:text-4xl font-bold text-charcoal-900 mt-1">Galería del restaurante</h2>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4">
                @foreach ($galleryImages as $idx => $imagePath)
                    <figure class="rounded-2xl overflow-hidden border border-bone-200 bg-bone-100 aspect-square">
                        <img
                            src="{{ asset('storage/' . $imagePath) }}"
                            alt="Ambiente y cocina de {{ $tenant->name }} ({{ $idx + 1 }})"
                            loading="lazy"
                            class="w-full h-full object-cover"
                        >
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 4. RESERVA DE MESA --}}
    <section id="reservar" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 pb-12 sm:pb-16">
        <div class="bg-charcoal-900 text-bone-50 rounded-3xl p-6 sm:p-10 shadow-xl border border-gold-500/25 overflow-hidden">
            <div class="mb-6">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-gold-400">Reserva online inmediata</p>
                <h2 class="font-restaurant-editorial text-3xl sm:text-4xl font-bold text-white mt-1">Reserva tu mesa en {{ $tenant->name }}</h2>
                <p class="text-sm text-bone-200/80 mt-1.5">Selecciona fecha, comensales, zona y turno disponible. Asignación automática sin duplicados.</p>
            </div>

            @if ($errors->any())
                <div class="mb-6 rounded-2xl border border-rose-500/40 bg-rose-500/15 px-4 py-3 text-sm text-rose-200">
                    <p class="font-semibold mb-1">Revisa los datos de tu reserva</p>
                    <ul class="list-disc pl-5 space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('public.restaurante.store', ['tenant' => $tenant->slug]) }}">
                @csrf
                <input type="hidden" name="date" :value="selectedDate">
                <input type="hidden" name="time_slot" :value="selectedTime ?? ''">
                <input type="hidden" name="party_size" :value="partySize">
                <input type="hidden" name="zone_preference" :value="zonePreference">

                <div class="grid lg:grid-cols-12 gap-8 items-start">
                    {{-- Columna izquierda: selector de mesa y datos --}}
                    <div class="lg:col-span-8 min-w-0 space-y-6">
                        {{-- 1. Fecha --}}
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-gold-300 mb-2.5">1. Fecha</p>
                            <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1 -mx-1 px-1">
                                @foreach ($dates as $day)
                                    <button
                                        type="button"
                                        @click="selectDate('{{ $day['value'] }}')"
                                        class="shrink-0 w-16 py-2.5 px-2 rounded-xl border text-center transition-colors duration-150"
                                        :style="selectedDate === '{{ $day['value'] }}' ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: var(--brand-ink);' : ''"
                                        :class="selectedDate === '{{ $day['value'] }}'
                                            ? 'font-bold'
                                            : 'border-white/10 bg-charcoal-800 text-bone-100 hover:border-gold-500/60'"
                                    >
                                        <span class="block text-[10px] uppercase opacity-80">{{ $day['day_name'] }}</span>
                                        <span class="block text-lg font-restaurant-editorial font-bold leading-tight mt-0.5">{{ $day['day_num'] }}</span>
                                        <span class="block text-[10px] opacity-80">{{ $day['month'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- 2. Comensales y Zona --}}
                        <div class="grid sm:grid-cols-2 gap-5">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-gold-300 mb-2.5">2. Comensales</p>
                                <div class="grid grid-cols-4 gap-2">
                                    @foreach ([1, 2, 3, 4, 5, 6, 8, 10] as $size)
                                        <button
                                            type="button"
                                            @click="selectPartySize({{ $size }})"
                                            class="py-2 rounded-xl border text-sm font-bold transition-colors duration-150"
                                            :style="partySize === {{ $size }} ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: var(--brand-ink);' : ''"
                                            :class="partySize === {{ $size }}
                                                ? ''
                                                : 'border-white/10 bg-charcoal-800 text-bone-100 hover:border-gold-500/60'"
                                        >
                                            {{ $size }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-gold-300 mb-2.5">3. Zona preferida</p>
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach ($zonePreferences as $zoneKey => $zoneLabel)
                                        <button
                                            type="button"
                                            @click="selectZone('{{ $zoneKey }}')"
                                            class="py-2.5 px-2 rounded-xl border text-xs font-bold transition-colors duration-150"
                                            :style="zonePreference === '{{ $zoneKey }}' ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: var(--brand-ink);' : ''"
                                            :class="zonePreference === '{{ $zoneKey }}'
                                                ? ''
                                                : 'border-white/10 bg-charcoal-800 text-bone-100 hover:border-gold-500/60'"
                                        >
                                            {{ $zoneLabel }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- 3. Turno / Hora --}}
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-gold-300 mb-2.5">4. Elige turno disponible</p>

                            <template x-if="loadingSlots">
                                <p class="text-sm text-bone-200/75 py-3">Consultando mesas disponibles...</p>
                            </template>

                            <template x-if="!loadingSlots && slots.length === 0">
                                <p class="text-sm text-amber-200 bg-amber-500/10 border border-amber-500/30 rounded-xl px-4 py-3">
                                    No quedan mesas libres para ese grupo y zona. Prueba seleccionando otra fecha o zona indiferente.
                                </p>
                            </template>

                            <div class="space-y-4" x-show="!loadingSlots && slots.length > 0">
                                <div x-show="lunchSlots.length > 0">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-bone-200/70 mb-2">Servicio de comidas</p>
                                    <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                                        <template x-for="slot in lunchSlots" :key="slot">
                                            <button
                                                type="button"
                                                @click="selectedTime = slot"
                                                class="py-2.5 px-2 rounded-xl border text-sm font-bold transition-colors duration-150"
                                                :style="selectedTime === slot ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: var(--brand-ink);' : ''"
                                                :class="selectedTime === slot
                                                    ? ''
                                                    : 'border-white/10 bg-charcoal-800 text-bone-100 hover:border-gold-500'"
                                                x-text="slot"
                                            ></button>
                                        </template>
                                    </div>
                                </div>

                                <div x-show="dinnerSlots.length > 0">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-bone-200/70 mb-2">Servicio de cenas</p>
                                    <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                                        <template x-for="slot in dinnerSlots" :key="slot">
                                            <button
                                                type="button"
                                                @click="selectedTime = slot"
                                                class="py-2.5 px-2 rounded-xl border text-sm font-bold transition-colors duration-150"
                                                :style="selectedTime === slot ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: var(--brand-ink);' : ''"
                                                :class="selectedTime === slot
                                                    ? ''
                                                    : 'border-white/10 bg-charcoal-800 text-bone-100 hover:border-gold-500'"
                                                x-text="slot"
                                            ></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 4. Datos de contacto --}}
                        <div class="pt-5 border-t border-white/10 space-y-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-gold-300">5. Datos de contacto</p>

                            <div class="grid sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="customer_name" class="block text-xs font-semibold text-bone-200 mb-1.5">Nombre y apellidos *</label>
                                    <input
                                        id="customer_name"
                                        name="customer_name"
                                        type="text"
                                        required
                                        value="{{ old('customer_name') }}"
                                        placeholder="Ej. Elena Vidal"
                                        class="w-full rounded-xl bg-charcoal-800 border border-white/15 px-3.5 py-2.5 text-sm text-white placeholder-bone-200/40 focus:border-gold-500 focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label for="customer_phone" class="block text-xs font-semibold text-bone-200 mb-1.5">Teléfono / WhatsApp *</label>
                                    <input
                                        id="customer_phone"
                                        name="customer_phone"
                                        type="tel"
                                        required
                                        value="{{ old('customer_phone') }}"
                                        placeholder="Ej. 600 980 120"
                                        class="w-full rounded-xl bg-charcoal-800 border border-white/15 px-3.5 py-2.5 text-sm text-white placeholder-bone-200/40 focus:border-gold-500 focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label for="customer_email" class="block text-xs font-semibold text-bone-200 mb-1.5">Correo electrónico (opcional)</label>
                                    <input
                                        id="customer_email"
                                        name="customer_email"
                                        type="email"
                                        value="{{ old('customer_email') }}"
                                        placeholder="nombre@correo.com"
                                        class="w-full rounded-xl bg-charcoal-800 border border-white/15 px-3.5 py-2.5 text-sm text-white placeholder-bone-200/40 focus:border-gold-500 focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label for="notes" class="block text-xs font-semibold text-bone-200 mb-1.5">Alergias o petición especial (opcional)</label>
                                    <input
                                        id="notes"
                                        name="notes"
                                        type="text"
                                        value="{{ old('notes') }}"
                                        placeholder="Ej. 1 celíaco, trona, celebración..."
                                        class="w-full rounded-xl bg-charcoal-800 border border-white/15 px-3.5 py-2.5 text-sm text-white placeholder-bone-200/40 focus:border-gold-500 focus:outline-none"
                                    >
                                </div>
                            </div>

                            <button
                                type="submit"
                                :disabled="!selectedTime"
                                class="restaurant-btn-primary w-full py-3.5 rounded-xl text-sm sm:text-base font-bold shadow-sm disabled:opacity-40 disabled:cursor-not-allowed"
                            >
                                Confirmar reserva de mesa
                            </button>
                        </div>
                    </div>

                    {{-- Columna derecha: Ticket resumen de reserva --}}
                    <aside class="lg:col-span-4 min-w-0 rounded-2xl border border-gold-500/30 bg-charcoal-800/85 p-5 sm:p-6 lg:sticky lg:top-20">
                        <div class="flex items-center justify-between pb-3 mb-4 border-b border-white/10">
                            <h3 class="font-restaurant-editorial text-2xl font-bold text-white">Tu mesa</h3>
                            <span class="text-[11px] uppercase tracking-wider font-bold text-gold-400">Sin prepago</span>
                        </div>

                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between gap-2">
                                <dt class="text-bone-200/70">Fecha</dt>
                                <dd class="font-semibold text-white text-right" x-text="selectedDate"></dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-bone-200/70">Comensales</dt>
                                <dd class="font-semibold text-white text-right" x-text="partySize + (partySize === 1 ? ' persona' : ' personas')"></dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-bone-200/70">Zona</dt>
                                <dd class="font-semibold text-white text-right" x-text="zoneLabels[zonePreference] || zonePreference"></dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-bone-200/70">Turno</dt>
                                <dd class="font-bold text-gold-400 text-right" x-text="selectedTime ? (selectedTime + ' h') : 'Pendiente'"></dd>
                            </div>
                        </dl>

                        <p class="text-[11px] text-bone-200/65 mt-5 pt-4 border-t border-white/10 leading-relaxed">
                            Al confirmar recibirás tu código de reserva al instante junto con enlaces para añadir la cita a tu calendario o enviarla por WhatsApp.
                        </p>
                    </aside>
                </div>
            </form>
        </div>
    </section>

    {{-- 5. CONTACTO Y UBICACIÓN --}}
    <section id="contacto" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 pb-12 sm:pb-16">
        <div class="rounded-3xl border border-bone-200 bg-white p-6 sm:p-10 shadow-sm">
            <div class="grid md:grid-cols-12 gap-8 items-center">
                <div class="md:col-span-7">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-gold-600">Contacto y ubicación</p>
                    <h2 class="font-restaurant-editorial text-3xl sm:text-4xl font-bold text-charcoal-900 mt-1">Visítanos o consúltanos por WhatsApp</h2>
                    <p class="mt-3 text-sm text-charcoal-700/85 leading-relaxed max-w-xl">
                        ¿Vienes en grupo grande, tienes alguna alergia severa o prefieres consultar sugerencias fuera de carta? Escríbenos directamente y te atendemos en horario de cocina.
                    </p>

                    <div class="mt-6 flex flex-wrap gap-3">
                        @if ($whatsappUrl)
                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="restaurant-btn-primary inline-flex items-center gap-2 px-5 py-3 rounded-xl text-sm font-bold shadow-sm"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                                </svg>
                                Escribir por WhatsApp
                            </a>
                        @endif

                        @if ($tenant->phone)
                            <a
                                href="tel:{{ preg_replace('/\s+/', '', $tenant->phone) }}"
                                class="inline-flex items-center gap-2 px-5 py-3 rounded-xl border border-bone-200 bg-bone-50 text-sm font-semibold text-charcoal-900 hover:border-charcoal-900 transition-colors duration-150"
                            >
                                <svg class="w-4 h-4 text-gold-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                Llamar {{ $tenant->phone }}
                            </a>
                        @endif
                    </div>
                </div>

                <div class="md:col-span-5 rounded-2xl border border-bone-200 bg-bone-50 p-5 sm:p-6 space-y-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-gold-600 font-bold">Horario y dirección</p>
                    <p class="font-restaurant-editorial font-bold text-2xl text-charcoal-900">{{ $tenant->name }}</p>

                    <dl class="space-y-3.5 text-sm">
                        @if ($tenant->address)
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-gold-600 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                                </svg>
                                <div>
                                    <dt class="text-[11px] uppercase tracking-wider text-charcoal-700/65">Dirección</dt>
                                    <dd class="text-charcoal-900 mt-0.5">{{ $tenant->address }}</dd>
                                </div>
                            </div>
                        @endif

                        <div class="flex items-start gap-3">
                            <svg class="w-4 h-4 text-gold-600 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <div>
                                <dt class="text-[11px] uppercase tracking-wider text-charcoal-700/65">Horario de cocina</dt>
                                <dd class="text-charcoal-900 mt-0.5">{{ $openingHours }}</dd>
                            </div>
                        </div>

                        @if ($tenant->phone)
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-gold-600 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                <div>
                                    <dt class="text-[11px] uppercase tracking-wider text-charcoal-700/65">Teléfono</dt>
                                    <dd class="text-charcoal-900 mt-0.5">{{ $tenant->phone }}</dd>
                                </div>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
    </section>

    {{-- Barra rápida móvil para alternar entre Carta QR y Reserva --}}
    <div class="sm:hidden fixed inset-x-0 bottom-0 z-30 bg-charcoal-950/95 backdrop-blur border-t border-white/15 px-4 py-2.5">
        <div class="grid grid-cols-2 gap-2.5">
            <a
                href="#carta"
                class="inline-flex items-center justify-center py-2.5 rounded-xl border border-gold-500/40 bg-white/10 text-gold-300 text-xs font-bold"
            >
                Ver carta QR
            </a>
            <a
                href="#reservar"
                class="restaurant-btn-primary inline-flex items-center justify-center py-2.5 rounded-xl text-xs font-bold"
            >
                Reservar mesa
            </a>
        </div>
    </div>
</div>

<script>
function restaurantSiteExperience(config) {
    return {
        categories: config.categories,
        allergenLabels: config.allergenLabels,
        zoneLabels: config.zoneLabels,
        slotsUrl: config.slotsUrl,
        selectedCategoryId: 'all',
        searchQuery: '',
        onlyVegetarian: false,
        onlyGlutenFree: false,
        excludedAllergens: [],
        tableLabel: '',

        selectedDate: config.initialDate,
        partySize: config.initialPartySize,
        zonePreference: config.initialZone,
        selectedTime: config.initialTime,
        slots: [],
        loadingSlots: false,

        init() {
            const params = new URLSearchParams(window.location.search);
            const mesa = params.get('mesa');
            if (mesa && mesa.trim() !== '') {
                this.tableLabel = 'Mesa: ' + mesa.trim();
            }

            this.fetchSlots();

            if (config.hasValidationErrors) {
                setTimeout(() => {
                    document.getElementById('reservar')?.scrollIntoView({ behavior: 'smooth' });
                }, 50);
            }
        },

        get hasActiveFilters() {
            return this.onlyVegetarian || this.onlyGlutenFree || this.excludedAllergens.length > 0 || this.searchQuery.trim() !== '';
        },

        resetFilters() {
            this.onlyVegetarian = false;
            this.onlyGlutenFree = false;
            this.excludedAllergens = [];
            this.searchQuery = '';
        },

        toggleAllergen(code) {
            if (this.excludedAllergens.includes(code)) {
                this.excludedAllergens = this.excludedAllergens.filter(item => item !== code);
            } else {
                this.excludedAllergens.push(code);
            }
        },

        get filteredCategories() {
            const q = this.searchQuery.trim().toLowerCase();

            return this.categories
                .filter(cat => this.selectedCategoryId === 'all' || cat.id === this.selectedCategoryId)
                .map(cat => ({
                    ...cat,
                    dishes: cat.dishes.filter(dish => {
                        if (this.onlyVegetarian && !dish.is_vegetarian) return false;
                        if (this.onlyGlutenFree && !dish.is_gluten_free) return false;
                        if (this.excludedAllergens.some(a => (dish.allergens || []).includes(a))) return false;
                        if (q !== '') {
                            const hay = (dish.name + ' ' + (dish.description || '')).toLowerCase();
                            if (!hay.includes(q)) return false;
                        }
                        return true;
                    }),
                }))
                .filter(cat => cat.dishes.length > 0);
        },

        get visibleDishesCount() {
            return this.filteredCategories.reduce((total, cat) => total + cat.dishes.length, 0);
        },

        categoryVisible(categoryId) {
            return this.filteredCategories.some(cat => cat.id === categoryId);
        },

        categoryVisibleCount(categoryId) {
            const cat = this.filteredCategories.find(c => c.id === categoryId);
            return cat ? cat.dishes.length : 0;
        },

        dishVisible(dishId) {
            return this.filteredCategories.some(cat => cat.dishes.some(d => d.id === dishId));
        },

        get lunchSlots() {
            return this.slots.filter(s => s < '17:00');
        },

        get dinnerSlots() {
            return this.slots.filter(s => s >= '17:00');
        },

        selectDate(date) {
            this.selectedDate = date;
            this.selectedTime = null;
            this.fetchSlots();
        },

        selectPartySize(size) {
            this.partySize = size;
            this.selectedTime = null;
            this.fetchSlots();
        },

        selectZone(zone) {
            this.zonePreference = zone;
            this.selectedTime = null;
            this.fetchSlots();
        },

        async fetchSlots() {
            this.loadingSlots = true;
            try {
                const params = new URLSearchParams({
                    date: this.selectedDate,
                    party_size: this.partySize,
                    zone_preference: this.zonePreference,
                });
                const res = await fetch(`${this.slotsUrl}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) {
                    this.slots = [];
                    return;
                }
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
