@extends('layouts.pistas', ['tenant' => $tenant])

@section('title', 'Reservar pista · ' . $tenant->name)
@section('description', $tenant->hero_subtitle ?: ('Reserva online tu pista deportiva en ' . $tenant->name . ' con disponibilidad en tiempo real.'))

@section('header')
    <header class="sticky top-0 z-30 bg-navy-900/95 backdrop-blur border-b border-white/10">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="#inicio" class="flex items-center gap-3 min-w-0">
                @if ($tenant->logo_path)
                    <img
                        src="{{ asset('storage/' . $tenant->logo_path) }}"
                        alt="{{ $tenant->name }}"
                        class="w-10 h-10 rounded-xl object-cover border border-white/15 shrink-0"
                    >
                @else
                    <span
                        class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-sm"
                        style="background-color: var(--brand-color); color: var(--brand-ink);"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2" />
                            <line x1="12" y1="5" x2="12" y2="19" />
                            <circle cx="12" cy="12" r="2.5" />
                        </svg>
                    </span>
                @endif
                <div class="min-w-0">
                    <span class="font-display font-bold text-white text-base sm:text-lg leading-none block truncate tracking-tight">
                        {{ $tenant->name }}
                    </span>
                    <span class="text-[11px] text-pitch-400 font-medium tracking-wide uppercase block truncate mt-0.5">
                        {{ $tenant->address ?: 'Reserva de pistas deportivas' }}
                    </span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-300">
                <a href="#pistas" class="hover:text-white transition-colors duration-150">Pistas y tarifas</a>
                <a href="#reservar" class="hover:text-white transition-colors duration-150">Disponibilidad</a>
                @if (count($galleryImages) > 0)
                    <a href="#galeria" class="hover:text-white transition-colors duration-150">Galería</a>
                @endif
                <a href="#instalaciones" class="hover:text-white transition-colors duration-150">Instalaciones</a>
            </nav>

            <a
                href="#reservar"
                class="pistas-btn-primary inline-flex items-center gap-2 font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl shrink-0 shadow-sm"
            >
                <span>Reservar pista</span>
                <svg class="w-4 h-4 hidden sm:inline" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                </svg>
            </a>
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
        'surface' => $c->surface ?: 'Superficie reglamentaria',
        'is_covered' => (bool) $c->is_covered,
        'hourly_rate' => number_format((float) $c->hourly_rate, 2, ',', '.'),
        'hourly_rate_raw' => (float) $c->hourly_rate,
        'photo_url' => $c->photo_path ? asset('storage/' . $c->photo_path) : null,
    ])->values();

    $presentSportKeys = $courts->pluck('sport_type')->unique()->values()->all();
    $presentSportLabels = collect($presentSportKeys)
        ->map(fn ($key) => $sportTypes[$key] ?? $key)
        ->implode(' · ');

    $minRate = $courts->min('hourly_rate');
    $heroTitle = $tenant->hero_title ?: ('Reserva tu pista en ' . $tenant->name . ' en segundos');
    $heroSubtitle = $tenant->hero_subtitle ?: 'Consulta la disponibilidad real por pista y bloquea tu franja de 60 minutos sin llamadas ni solapes.';
    $openingHours = $tenant->opening_hours ?: 'Lun–Dom · 08:00 – 22:00';
@endphp

<div
    x-data="courtBookingFlow({
        courts: @js($courtsData),
        dates: @js($dates),
        slotsUrl: @js(route('public.pistas.slots', ['tenant' => $tenant->slug])),
        initialCourtId: @js(old('court_id') ? (int) old('court_id') : ($courts->first()?->id)),
        initialDate: @js(old('date', $dates[0]['value'] ?? now()->format('Y-m-d'))),
        initialTime: @js(old('start_time')),
        hasValidationErrors: @js($errors->any()),
    })"
    x-init="init()"
    class="pb-24 sm:pb-0"
>
    {{-- 1. PORTADA / HERO --}}
    <section id="inicio" class="relative overflow-hidden bg-navy-900 text-white border-b border-white/10">
        @if ($tenant->hero_image_path)
            <div
                class="absolute inset-0 bg-cover bg-center opacity-20 pointer-events-none"
                style="background-image: url('{{ asset('storage/' . $tenant->hero_image_path) }}');"
                aria-hidden="true"
            ></div>
        @endif
        <div class="absolute inset-0 bg-gradient-to-b from-navy-950/90 via-navy-900/85 to-navy-900 pitch-pattern pointer-events-none" aria-hidden="true"></div>

        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-12 sm:pt-14 sm:pb-16">
            <div class="grid lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                <div class="lg:col-span-7 text-left">
                    <div class="inline-flex items-center gap-2 bg-white/10 border border-white/15 backdrop-blur-sm rounded-full px-3.5 py-1.5 text-xs font-medium text-pitch-400 mb-5">
                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: var(--brand-color);"></span>
                        <span>{{ $openingHours }}</span>
                    </div>

                    <h1 class="font-display text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.1] text-white">
                        {{ $heroTitle }}
                    </h1>

                    <p class="mt-4 text-slate-300 text-sm sm:text-base leading-relaxed max-w-xl">
                        {{ $heroSubtitle }}
                    </p>

                    <div class="mt-7 flex flex-col sm:flex-row flex-wrap gap-3">
                        <a
                            href="#reservar"
                            class="pistas-btn-primary inline-flex items-center justify-center gap-2 font-bold text-sm sm:text-base px-6 py-3.5 rounded-xl shadow-lg"
                        >
                            <span>Ver horarios disponibles</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </a>
                        <a
                            href="#pistas"
                            class="inline-flex items-center justify-center gap-2 bg-white/10 hover:bg-white/15 border border-white/20 text-white font-semibold text-sm sm:text-base px-6 py-3.5 rounded-xl transition-colors duration-150"
                        >
                            Explorar pistas y tarifas
                        </a>
                        @if ($whatsappUrl)
                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center gap-2 bg-white/5 hover:bg-white/10 border border-white/15 text-slate-200 font-medium text-sm px-5 py-3.5 rounded-xl transition-colors duration-150"
                            >
                                <svg class="w-4 h-4 text-pitch-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                                </svg>
                                WhatsApp
                            </a>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-5">
                    @if ($tenant->hero_image_path)
                        <div class="relative rounded-2xl overflow-hidden border border-white/15 bg-navy-800 aspect-[4/3] shadow-2xl">
                            <img
                                src="{{ asset('storage/' . $tenant->hero_image_path) }}"
                                alt="{{ $tenant->name }}"
                                class="w-full h-full object-cover"
                            >
                            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-navy-950/90 via-navy-950/40 to-transparent p-4">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-pitch-400">
                                    Disponibilidad en tiempo real
                                </p>
                                <p class="text-sm font-semibold text-white mt-0.5">
                                    {{ $presentSportLabels ?: 'Pistas deportivas' }} · Franjas de 60 min
                                </p>
                            </div>
                        </div>
                    @else
                        {{-- TODO: imagen pendiente --}}
                        <div class="rounded-2xl border border-white/15 bg-navy-800/80 aspect-[4/3] p-6 flex flex-col items-center justify-center text-center shadow-xl">
                            <span class="w-14 h-14 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center text-pitch-400 mb-4">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="14" rx="2" />
                                    <line x1="12" y1="5" x2="12" y2="19" />
                                    <circle cx="12" cy="12" r="2.5" />
                                </svg>
                            </span>
                            <p class="font-display text-lg font-bold text-white">{{ $tenant->name }}</p>
                            <p class="text-xs text-slate-300 mt-1 max-w-xs">
                                {{ $presentSportLabels ?: 'Complejo deportivo' }} · Reserva directa por franja horaria
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Indicadores rápidos --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-10 pt-8 border-t border-white/10">
                <div class="bg-white/5 border border-white/10 rounded-xl p-3.5">
                    <p class="font-display text-xl sm:text-2xl font-bold text-white">
                        {{ $courts->count() }} {{ $courts->count() === 1 ? 'Pista' : 'Pistas' }}
                    </p>
                    <p class="text-xs text-slate-300 mt-0.5 truncate">{{ $presentSportLabels ?: 'Instalaciones activas' }}</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-xl p-3.5">
                    <p class="font-display text-xl sm:text-2xl font-bold text-pitch-400">60 min</p>
                    <p class="text-xs text-slate-300 mt-0.5">Franjas sin solapes</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-xl p-3.5">
                    <p class="font-display text-xl sm:text-2xl font-bold text-white">
                        {{ $minRate !== null ? 'Desde ' . number_format((float) $minRate, 2, ',', '.') . ' €' : 'Tarifa oficial' }}
                    </p>
                    <p class="text-xs text-slate-300 mt-0.5">Precio por hora completa</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-xl p-3.5">
                    <p class="font-display text-xl sm:text-2xl font-bold text-pitch-400">100% Online</p>
                    <p class="text-xs text-slate-300 mt-0.5">Código y calendario .ics</p>
                </div>
            </div>
        </div>
    </section>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 space-y-16">
        {{-- 2. LISTADO DE PISTAS Y TARIFAS --}}
        <section id="pistas">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-7">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.14em]" style="color: var(--brand-color);">
                        Instalaciones y tarifas
                    </p>
                    <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-navy-900 mt-1">
                        Pistas disponibles en {{ $tenant->name }}
                    </h2>
                    <p class="text-sm text-slate-600 mt-1.5 max-w-2xl">
                        Consulta superficie, tipo de instalación y tarifa por hora. Pulsa en cualquier pista para comprobar sus franjas libres.
                    </p>
                </div>

                @if (count($presentSportKeys) > 1)
                    <div class="inline-flex flex-wrap bg-white border border-slate-200 p-1 rounded-xl shadow-sm self-start md:self-auto" role="group" aria-label="Filtrar pistas por deporte">
                        <button
                            type="button"
                            @click="activeSport = 'all'"
                            class="px-3.5 py-2 rounded-lg text-xs font-bold transition-colors duration-150"
                            :class="activeSport === 'all' ? 'bg-navy-900 text-white shadow-sm' : 'text-slate-600 hover:text-navy-900'"
                        >
                            Todas ({{ $courts->count() }})
                        </button>
                        @foreach ($presentSportKeys as $sportKey)
                            <button
                                type="button"
                                @click="activeSport = '{{ $sportKey }}'"
                                class="px-3.5 py-2 rounded-lg text-xs font-bold transition-colors duration-150"
                                :class="activeSport === '{{ $sportKey }}' ? 'bg-navy-900 text-white shadow-sm' : 'text-slate-600 hover:text-navy-900'"
                            >
                                {{ $sportTypes[$sportKey] ?? $sportKey }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse ($courts as $court)
                    <article
                        x-show="activeSport === 'all' || activeSport === '{{ $court->sport_type }}'"
                        class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between transition-colors duration-150 hover:border-navy-700/40"
                    >
                        <div>
                            @if ($court->photo_path)
                                <div class="aspect-[16/10] bg-navy-900 overflow-hidden border-b border-slate-200">
                                    <img
                                        src="{{ asset('storage/' . $court->photo_path) }}"
                                        alt="{{ $court->name }}"
                                        class="w-full h-full object-cover"
                                    >
                                </div>
                            @else
                                {{-- TODO: imagen pendiente --}}
                            @endif

                            <div class="p-5">
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold uppercase tracking-wide bg-navy-900 text-white">
                                        {{ $sportTypes[$court->sport_type] ?? $court->sport_type }}
                                    </span>
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold border {{ $court->is_covered ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                        {{ $court->is_covered ? 'Cubierta' : 'Exterior' }}
                                    </span>
                                </div>

                                <h3 class="font-display text-lg font-bold text-navy-900 leading-snug">
                                    {{ $court->name }}
                                </h3>

                                <dl class="mt-3 space-y-1.5 text-xs text-slate-600">
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Superficie</dt>
                                        <dd class="font-medium text-slate-800 text-right">{{ $court->surface ?: 'Reglamentaria' }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Duración de franja</dt>
                                        <dd class="font-medium text-slate-800 text-right">60 minutos</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>

                        <div class="px-5 pb-5 pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-500 font-semibold">Tarifa / franja</p>
                                <p class="font-display text-xl font-extrabold text-navy-900">
                                    {{ number_format((float) $court->hourly_rate, 2, ',', '.') }} €
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="pickCourtAndScroll({{ $court->id }})"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold transition-colors duration-150 border"
                                :class="selectedCourtId === {{ $court->id }}
                                    ? 'bg-navy-900 text-white border-navy-900'
                                    : 'bg-slate-50 text-navy-900 border-slate-200 hover:border-navy-900'"
                            >
                                <span x-text="selectedCourtId === {{ $court->id }} ? 'Seleccionada' : 'Ver horarios'"></span>
                            </button>
                        </div>
                    </article>
                @empty
                    <div class="md:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                        <p class="text-sm font-medium text-slate-600">No hay pistas activas disponibles en este momento.</p>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- 3. MOTOR DE RESERVA EN PASOS --}}
        <section id="reservar" class="scroll-mt-20">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.14em]" style="color: var(--brand-color);">
                        Reserva en tiempo real
                    </p>
                    <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-navy-900 mt-1">
                        Elige pista, fecha y franja horaria
                    </h2>
                </div>
                <div class="inline-flex items-center gap-2 text-xs font-semibold px-3.5 py-1.5 rounded-full bg-white border border-slate-200 text-slate-700 self-start md:self-auto shadow-sm">
                    <span class="w-2 h-2 rounded-full" style="background-color: var(--brand-color);"></span>
                    <span x-text="selectedCourt ? (selectedCourt.name + ' · ' + selectedCourt.hourly_rate + ' €/h') : 'Selecciona una pista'"></span>
                </div>
            </div>

            @if ($errors->any())
                <div class="mb-6 rounded-2xl border border-rose-300 bg-rose-50 px-5 py-4 text-sm text-rose-800">
                    <p class="font-bold mb-1">Revisa los datos de tu reserva</p>
                    <ul class="list-disc pl-5 space-y-0.5 text-xs sm:text-sm">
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
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-bold bg-navy-900 text-white">1</span>
                            <div>
                                <h3 class="font-display text-base sm:text-lg font-bold text-navy-900">Selecciona tu pista</h3>
                                <p class="text-xs text-slate-500">Filtra por modalidad y elige la instalación</p>
                            </div>
                        </div>
                        <span class="text-xs font-semibold text-slate-600" x-text="selectedCourt ? selectedCourt.name : 'Pendiente'"></span>
                    </div>

                    <div class="flex flex-wrap gap-2 mb-4">
                        <button
                            type="button"
                            @click="activeSport = 'all'"
                            class="px-3.5 py-1.5 rounded-lg border text-xs font-bold transition-colors duration-150"
                            :class="activeSport === 'all' ? 'border-navy-900 bg-navy-900 text-white' : 'border-slate-200 bg-slate-50 text-slate-600 hover:text-navy-900'"
                        >
                            Todas las pistas
                        </button>
                        @foreach ($sportTypes as $key => $label)
                            @if (in_array($key, $presentSportKeys, true))
                                <button
                                    type="button"
                                    @click="activeSport = '{{ $key }}'"
                                    class="px-3.5 py-1.5 rounded-lg border text-xs font-bold transition-colors duration-150"
                                    :class="activeSport === '{{ $key }}' ? 'border-navy-900 bg-navy-900 text-white' : 'border-slate-200 bg-slate-50 text-slate-600 hover:text-navy-900'"
                                >
                                    {{ $label }}
                                </button>
                            @endif
                        @endforeach
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @forelse ($courts as $court)
                            <button
                                type="button"
                                x-show="activeSport === 'all' || activeSport === '{{ $court->sport_type }}'"
                                @click="selectCourt({{ $court->id }})"
                                class="w-full text-left p-4 rounded-xl border-2 transition-colors duration-150"
                                :class="selectedCourtId === {{ $court->id }}
                                    ? 'border-navy-900 bg-slate-50 shadow-sm'
                                    : 'border-slate-200 bg-white hover:border-slate-400'"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <span class="text-sm font-bold text-navy-900 leading-snug">{{ $court->name }}</span>
                                    <span class="text-sm font-extrabold text-navy-900 shrink-0">{{ number_format((float) $court->hourly_rate, 2, ',', '.') }} €/h</span>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                                    <span class="font-semibold text-slate-700">{{ $sportTypes[$court->sport_type] ?? $court->sport_type }}</span>
                                    <span>·</span>
                                    <span>{{ $court->is_covered ? 'Cubierta' : 'Exterior' }}</span>
                                    @if ($court->surface)
                                        <span>·</span>
                                        <span>{{ $court->surface }}</span>
                                    @endif
                                </div>
                            </button>
                        @empty
                            <p class="text-sm text-slate-500 sm:col-span-2 lg:col-span-3">No hay pistas activas disponibles.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Paso 2: Fecha y franja horaria --}}
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-bold bg-navy-900 text-white">2</span>
                            <div>
                                <h3 class="font-display text-base sm:text-lg font-bold text-navy-900">Fecha y franja disponible</h3>
                                <p class="text-xs text-slate-500">Turnos de 60 minutos en horario real de la pista seleccionada</p>
                            </div>
                        </div>
                        <span class="text-xs font-semibold text-slate-600" x-text="selectedTime ? (selectedDate + ' · ' + selectedTimeRange) : 'Elige fecha y hora'"></span>
                    </div>

                    <div class="flex gap-2 overflow-x-auto no-scrollbar pb-2 -mx-1 px-1">
                        @foreach ($dates as $day)
                            <button
                                type="button"
                                @click="selectDate('{{ $day['value'] }}')"
                                class="shrink-0 w-[4.5rem] py-2.5 px-2 rounded-xl border text-center transition-colors duration-150"
                                :class="selectedDate === '{{ $day['value'] }}'
                                    ? 'border-navy-900 bg-navy-900 text-white shadow-sm'
                                    : 'border-slate-200 bg-white text-navy-900 hover:border-slate-400'"
                            >
                                <span class="block text-[11px] uppercase tracking-wide opacity-75">{{ $day['day_name'] }}</span>
                                <span class="block text-base font-display font-extrabold leading-tight mt-0.5">{{ $day['day_num'] }}</span>
                                <span class="block text-[11px] opacity-75">{{ $day['month'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-5 pt-5 border-t border-slate-100">
                        <template x-if="!selectedCourtId">
                            <p class="text-sm text-slate-500 py-4 border border-dashed border-slate-200 rounded-xl px-4 text-center">
                                Selecciona una pista en el paso 1 para consultar sus franjas disponibles.
                            </p>
                        </template>

                        <template x-if="selectedCourtId && loadingSlots">
                            <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-7 gap-2.5 animate-pulse">
                                <div class="h-12 bg-slate-100 rounded-xl"></div>
                                <div class="h-12 bg-slate-100 rounded-xl"></div>
                                <div class="h-12 bg-slate-100 rounded-xl"></div>
                                <div class="h-12 bg-slate-100 rounded-xl"></div>
                                <div class="h-12 bg-slate-100 rounded-xl"></div>
                                <div class="h-12 bg-slate-100 rounded-xl"></div>
                                <div class="h-12 bg-slate-100 rounded-xl"></div>
                            </div>
                        </template>

                        <template x-if="selectedCourtId && !loadingSlots && slots.length === 0">
                            <div class="text-sm text-amber-900 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3.5">
                                Pista completa para esta fecha. Selecciona otro día o prueba otra pista del complejo.
                            </div>
                        </template>

                        <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-7 gap-2.5" x-show="selectedCourtId && !loadingSlots && slots.length > 0" x-cloak>
                            <template x-for="slot in slots" :key="slot">
                                <button
                                    type="button"
                                    @click="selectedTime = slot"
                                    class="py-3 px-2.5 rounded-xl border text-center transition-colors duration-150"
                                    :style="selectedTime === slot ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: var(--brand-ink);' : ''"
                                    :class="selectedTime === slot ? 'shadow-sm font-bold' : 'border-emerald-200 bg-emerald-50/50 text-navy-900 hover:border-navy-900 font-semibold'"
                                >
                                    <span class="block text-sm leading-none" x-text="slot"></span>
                                    <span class="block text-[10px] mt-1 opacity-75" x-text="formatSlotEnd(slot)"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Paso 3: Datos de contacto y confirmación --}}
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
                    <div class="flex items-center gap-3 mb-5">
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-bold bg-navy-900 text-white">3</span>
                        <div>
                            <h3 class="font-display text-base sm:text-lg font-bold text-navy-900">Datos del titular de la reserva</h3>
                            <p class="text-xs text-slate-500">Recibirás tu código de confirmación al instante para presentar en recepción</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="customer_name" class="block text-xs font-bold text-slate-700 mb-1.5">Nombre y apellidos *</label>
                                <input
                                    id="customer_name"
                                    name="customer_name"
                                    type="text"
                                    required
                                    value="{{ old('customer_name') }}"
                                    placeholder="Ej. Carlos Pons"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-navy-900 focus:outline-none focus:ring-2 focus:ring-navy-900/10"
                                >
                            </div>
                            <div>
                                <label for="customer_phone" class="block text-xs font-bold text-slate-700 mb-1.5">Teléfono móvil *</label>
                                <input
                                    id="customer_phone"
                                    name="customer_phone"
                                    type="tel"
                                    required
                                    value="{{ old('customer_phone') }}"
                                    placeholder="Ej. 600 450 900"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-navy-900 focus:outline-none focus:ring-2 focus:ring-navy-900/10"
                                >
                            </div>
                            <div class="sm:col-span-2">
                                <label for="customer_email" class="block text-xs font-bold text-slate-700 mb-1.5">Correo electrónico (opcional)</label>
                                <input
                                    id="customer_email"
                                    name="customer_email"
                                    type="email"
                                    value="{{ old('customer_email') }}"
                                    placeholder="jugador@correo.com"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-navy-900 focus:outline-none focus:ring-2 focus:ring-navy-900/10"
                                >
                            </div>
                        </div>

                        <div class="lg:col-span-5 rounded-2xl bg-slate-50 border border-slate-200 p-4 sm:p-5">
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">Resumen de tu pista</p>
                            <dl class="mt-3 space-y-2 text-xs sm:text-sm">
                                <div class="flex justify-between gap-3">
                                    <dt class="text-slate-500">Pista</dt>
                                    <dd class="font-bold text-navy-900 text-right" x-text="selectedCourt ? selectedCourt.name : 'Sin seleccionar'"></dd>
                                </div>
                                <div class="flex justify-between gap-3">
                                    <dt class="text-slate-500">Fecha</dt>
                                    <dd class="font-semibold text-slate-800 text-right" x-text="selectedDate || '—'"></dd>
                                </div>
                                <div class="flex justify-between gap-3">
                                    <dt class="text-slate-500">Franja (60 min)</dt>
                                    <dd class="font-semibold text-slate-800 text-right" x-text="selectedTime ? selectedTimeRange : 'Elige una hora'"></dd>
                                </div>
                                <div class="pt-2.5 mt-2.5 border-t border-slate-200 flex items-baseline justify-between gap-3">
                                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Tarifa oficial</dt>
                                    <dd class="font-display text-2xl font-extrabold text-navy-900" x-text="selectedCourt ? (selectedCourt.hourly_rate + ' €') : '—'"></dd>
                                </div>
                            </dl>

                            <button
                                type="submit"
                                :disabled="!canSubmit"
                                class="hidden sm:inline-flex mt-5 w-full pistas-btn-primary items-center justify-center gap-2 px-5 py-3.5 rounded-xl text-sm font-bold shadow-sm disabled:opacity-40 disabled:cursor-not-allowed"
                            >
                                Confirmar reserva de pista
                            </button>
                            <p class="mt-2.5 text-[11px] text-slate-500 leading-relaxed">
                                Pago en recepción del complejo. El importe definitivo se valida en el servidor según la tarifa activa de la pista.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Barra fija móvil --}}
                <div class="sm:hidden fixed inset-x-0 bottom-0 z-30 bg-white border-t border-slate-200 px-4 py-3 shadow-lg">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-navy-900 truncate" x-text="selectedCourt ? selectedCourt.name : 'Selecciona pista'"></p>
                            <p class="text-[11px] text-slate-500 truncate" x-text="selectedTime ? (selectedDate + ' · ' + selectedTimeRange + ' · ' + (selectedCourt?.hourly_rate ?? '') + ' €') : 'Elige fecha y franja'"></p>
                        </div>
                        <button
                            type="submit"
                            :disabled="!canSubmit"
                            class="pistas-btn-primary px-5 py-2.5 rounded-xl text-sm font-bold shrink-0 disabled:opacity-40"
                        >
                            Reservar
                        </button>
                    </div>
                </div>
            </form>
        </section>

        {{-- 4. GALERÍA OPCIONAL DEL NEGOCIO --}}
        @if (count($galleryImages) > 0)
            <section id="galeria" class="scroll-mt-20">
                <div class="mb-6">
                    <p class="text-xs font-bold uppercase tracking-[0.14em]" style="color: var(--brand-color);">
                        Galería del complejo
                    </p>
                    <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-navy-900 mt-1">
                        Nuestras pistas e instalaciones
                    </h2>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                    @foreach ($galleryImages as $index => $imagePath)
                        <div class="aspect-[4/3] rounded-2xl overflow-hidden border border-slate-200 bg-slate-100 shadow-sm">
                            <img
                                src="{{ asset('storage/' . $imagePath) }}"
                                alt="{{ $tenant->name }} · Imagen {{ $index + 1 }}"
                                class="w-full h-full object-cover"
                            >
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 5. INSTALACIONES Y CONTACTO --}}
        <section id="instalaciones" class="scroll-mt-20 bg-navy-900 text-white rounded-3xl p-6 sm:p-10 relative overflow-hidden">
            <div class="absolute inset-0 pitch-pattern opacity-45 pointer-events-none" aria-hidden="true"></div>

            <div class="relative grid md:grid-cols-12 gap-6 items-center">
                <div class="md:col-span-7">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-pitch-400">Complejo deportivo</p>
                    <h2 class="font-display text-2xl sm:text-3xl font-extrabold mt-1">Todo listo para tu partido</h2>
                    <p class="text-slate-300 text-sm sm:text-base mt-2 max-w-xl leading-relaxed">
                        Organiza tu partido de forma directa en {{ $tenant->name }}. Bloqueo inmediato de pista, confirmación con código único y sincronización con tu calendario.
                    </p>

                    <div class="grid sm:grid-cols-3 gap-3 mt-6">
                        <div class="bg-white/10 rounded-xl p-3.5 border border-white/10">
                            <svg class="w-5 h-5 text-pitch-400 mb-2" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2" />
                                <line x1="12" y1="5" x2="12" y2="19" />
                            </svg>
                            <p class="font-bold text-sm text-white">Pistas cuidadas</p>
                            <p class="text-xs text-slate-300 mt-1">Superficies reglamentarias e iluminación para juego nocturno.</p>
                        </div>
                        <div class="bg-white/10 rounded-xl p-3.5 border border-white/10">
                            <svg class="w-5 h-5 text-pitch-400 mb-2" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <polyline points="12 7 12 12 15 14" />
                            </svg>
                            <p class="font-bold text-sm text-white">Sin solapes</p>
                            <p class="text-xs text-slate-300 mt-1">Disponibilidad en vivo conectada al panel del complejo.</p>
                        </div>
                        <div class="bg-white/10 rounded-xl p-3.5 border border-white/10">
                            <svg class="w-5 h-5 text-pitch-400 mb-2" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="18" rx="2" />
                                <line x1="16" y1="2" x2="16" y2="6" />
                                <line x1="8" y1="2" x2="8" y2="6" />
                                <line x1="3" y1="10" x2="21" y2="10" />
                            </svg>
                            <p class="font-bold text-sm text-white">Calendario .ics</p>
                            <p class="text-xs text-slate-300 mt-1">Guarda tu partido en Google Calendar o compártelo por WhatsApp.</p>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-5 bg-white/10 border border-white/15 rounded-2xl p-5 sm:p-6 backdrop-blur-sm">
                    <p class="text-xs uppercase tracking-[0.14em] text-pitch-400 font-bold">Horario y contacto</p>
                    <p class="font-display font-bold text-lg text-white mt-1">{{ $tenant->name }}</p>

                    <ul class="text-sm text-slate-200 space-y-2.5 mt-4">
                        @if ($tenant->address)
                            <li class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-pitch-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10z" />
                                    <circle cx="12" cy="11" r="2" />
                                </svg>
                                <span>{{ $tenant->address }}</span>
                            </li>
                        @endif
                        <li class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-pitch-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <polyline points="12 7 12 12 15 14" />
                            </svg>
                            <span>{{ $openingHours }}</span>
                        </li>
                        @if ($tenant->phone)
                            <li class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-pitch-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z" />
                                </svg>
                                <a href="tel:{{ preg_replace('/\s+/', '', $tenant->phone) }}" class="hover:text-white transition-colors">
                                    {{ $tenant->phone }}
                                </a>
                            </li>
                        @endif
                    </ul>

                    <div class="mt-5 flex flex-col gap-2.5">
                        @if ($whatsappUrl)
                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="pistas-btn-primary w-full inline-flex items-center justify-center gap-2 font-bold text-sm py-3 px-4 rounded-xl shadow-sm"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                                </svg>
                                Consultar por WhatsApp
                            </a>
                        @endif
                        <a
                            href="#reservar"
                            class="w-full inline-flex items-center justify-center bg-white/10 hover:bg-white/20 border border-white/15 text-white font-semibold text-sm py-2.5 px-4 rounded-xl transition-colors"
                        >
                            Ir al calendario de reservas
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
function courtBookingFlow(config) {
    return {
        courts: config.courts,
        dates: config.dates,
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
        get selectedTimeRange() {
            if (!this.selectedTime) {
                return '';
            }
            return `${this.selectedTime} - ${this.formatSlotEnd(this.selectedTime)}`;
        },
        formatSlotEnd(slot) {
            if (!slot || typeof slot !== 'string' || !slot.includes(':')) {
                return '';
            }
            const [hourStr, minStr] = slot.split(':');
            const nextHour = (parseInt(hourStr, 10) + 1) % 24;
            return `${String(nextHour).padStart(2, '0')}:${minStr}`;
        },
        init() {
            if (this.selectedCourtId && this.selectedDate) {
                this.fetchSlots();
            }
            if (config.hasValidationErrors) {
                const target = document.getElementById('reservar');
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        },
        pickCourtAndScroll(id) {
            this.selectCourt(id);
            const target = document.getElementById('reservar');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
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
