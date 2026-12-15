@extends('layouts.barber', ['tenant' => $tenant])

@section('title', $tenant->name . ' · Barbería y reserva de cita online')
@section('description', $tenant->hero_subtitle ?: 'Reserva tu turno online en ' . $tenant->name . '. Elige servicio, barbero y hora libre sin esperas.')

@section('header')
    <header class="sticky top-0 z-30 bg-matte-950/95 backdrop-blur border-b border-white/10">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="#inicio" class="flex items-center gap-3 min-w-0">
                @if ($tenant->logo_path)
                    <img
                        src="{{ asset('storage/' . $tenant->logo_path) }}"
                        alt="{{ $tenant->name }}"
                        class="w-10 h-10 rounded-md object-cover border border-white/15 shrink-0"
                    >
                @else
                    <span
                        class="w-10 h-10 rounded-md flex items-center justify-center shrink-0 border border-white/15"
                        style="background-color: var(--brand-color); color: var(--brand-ink);"
                        aria-hidden="true"
                    >
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/>
                            <line x1="20" y1="4" x2="8.12" y2="15.88"/>
                            <line x1="14.47" y1="14.48" x2="20" y2="20"/>
                            <line x1="8.12" y1="8.12" x2="12" y2="12"/>
                        </svg>
                    </span>
                @endif
                <div class="min-w-0">
                    <span class="font-serif font-bold text-white text-base sm:text-lg leading-none block truncate">{{ $tenant->name }}</span>
                    @if ($tenant->address)
                        <span class="text-[11px] text-zinc-400 tracking-wide block truncate mt-1">{{ $tenant->address }}</span>
                    @endif
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-xs font-medium uppercase tracking-[0.08em] text-zinc-400">
                <a href="#servicios" class="hover:text-white transition-colors duration-150">Servicios</a>
                <a href="#equipo" class="hover:text-white transition-colors duration-150">Equipo</a>
                @if (! empty($galleryImages))
                    <a href="#galeria" class="hover:text-white transition-colors duration-150">Galería</a>
                @endif
                <a href="#reservar" class="hover:text-white transition-colors duration-150">Reservar</a>
                <a href="#contacto" class="hover:text-white transition-colors duration-150">Contacto</a>
            </nav>

            <a
                href="#reservar"
                class="barber-btn-primary inline-flex items-center gap-2 font-semibold text-xs sm:text-sm px-4 py-2.5 rounded-md shrink-0"
            >
                Pedir cita
            </a>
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
        'specialty' => $b->specialty ?: 'Barbero titular',
        'photo_url' => $b->photo_path ? asset('storage/' . $b->photo_path) : null,
        'initials' => strtoupper(collect(explode(' ', trim($b->name)))->filter()->take(2)->map(fn ($p) => substr($p, 0, 1))->implode('')),
    ])->values();

    $heroTitle = $tenant->hero_title ?: ('Corte clásico y barba a medida en ' . $tenant->name);
    $heroSubtitle = $tenant->hero_subtitle ?: 'Reserva tu sillón en segundos eligiendo servicio, barbero y hora libre. Turnos puntuales sin solapes y confirmación directa.';
    $openingHours = $tenant->opening_hours ?: 'Lun–Sáb · 09:30 – 13:30 · 16:00 – 20:00';
@endphp

<div
    x-data="barberSiteBooking({
        services: @js($servicesData),
        barbers: @js($barbersData),
        dates: @js($dates),
        slotsUrl: @js(route('public.booking.slots', ['tenant' => $tenant->slug])),
        initialServiceId: @js(old('service_id') ? (int) old('service_id') : null),
        initialBarberId: @js(old('barber_id') ? (int) old('barber_id') : ($barbers->count() === 1 ? $barbers->first()->id : null)),
        initialDate: @js(old('date', $dates[0]['value'] ?? now()->format('Y-m-d'))),
        initialTime: @js(old('start_time')),
        hasValidationErrors: @js($errors->any()),
    })"
    x-init="init()"
    class="pb-24 sm:pb-0"
>
    {{-- 1. PORTADA / HERO --}}
    <section id="inicio" class="relative overflow-hidden bg-matte-900 border-b border-white/10">
        <div class="absolute inset-0 barber-grid opacity-75 pointer-events-none" aria-hidden="true"></div>

        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 lg:py-20">
            <div class="grid lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                <div class="lg:col-span-7 text-left">
                    <div class="inline-flex items-center gap-2 rounded-md border border-white/15 bg-matte-950/70 px-3 py-1.5 text-xs font-medium text-zinc-300 mb-5">
                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: var(--brand-color);"></span>
                        <span>{{ $openingHours }}</span>
                    </div>

                    <h1 class="font-serif text-3xl sm:text-5xl font-bold tracking-tight leading-[1.12] text-white">
                        {{ $heroTitle }}
                    </h1>

                    <p class="mt-4 text-zinc-300 text-sm sm:text-base leading-relaxed max-w-xl">
                        {{ $heroSubtitle }}
                    </p>

                    <div class="mt-7 flex flex-col sm:flex-row gap-3">
                        <a
                            href="#reservar"
                            class="barber-btn-primary inline-flex items-center justify-center gap-2 font-semibold text-sm sm:text-base px-6 py-3.5 rounded-md"
                        >
                            Reservar mi turno ahora
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/>
                            </svg>
                        </a>
                        <a
                            href="#servicios"
                            class="inline-flex items-center justify-center gap-2 border border-white/15 bg-matte-950/60 hover:border-white/35 text-zinc-100 font-medium text-sm sm:text-base px-6 py-3.5 rounded-md transition-colors duration-150"
                        >
                            Ver carta de servicios
                        </a>
                    </div>
                </div>

                {{-- Imagen principal del negocio o marcador neutral --}}
                <div class="lg:col-span-5">
                    @if ($tenant->hero_image_path)
                        <div class="rounded-lg overflow-hidden border border-white/15 bg-matte-950 aspect-[4/3]">
                            <img
                                src="{{ asset('storage/' . $tenant->hero_image_path) }}"
                                alt="{{ $tenant->name }}"
                                class="w-full h-full object-cover"
                            >
                        </div>
                    @else
                        {{-- TODO: imagen pendiente (subir imagen principal de portada desde /app/{slug}/profile) --}}
                        <div class="rounded-lg border border-white/15 bg-matte-950/90 aspect-[4/3] p-6 sm:p-8 flex flex-col justify-between relative overflow-hidden">
                            <div class="absolute inset-0 barber-grid opacity-60 pointer-events-none" aria-hidden="true"></div>
                            <div class="relative flex items-center justify-between">
                                <span class="text-[11px] font-medium uppercase tracking-[0.14em] text-zinc-400">Barbería · Reserva directa</span>
                                <span class="w-8 h-8 rounded-md flex items-center justify-center border border-white/15" style="background-color: var(--brand-color); color: var(--brand-ink);">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/>
                                        <line x1="20" y1="4" x2="8.12" y2="15.88"/>
                                        <line x1="14.47" y1="14.48" x2="20" y2="20"/>
                                        <line x1="8.12" y1="8.12" x2="12" y2="12"/>
                                    </svg>
                                </span>
                            </div>
                            <div class="relative border-t border-white/10 pt-5">
                                <p class="font-serif text-2xl font-bold text-white">{{ $tenant->name }}</p>
                                <p class="mt-1.5 text-xs text-zinc-400">
                                    {{ $tenant->address ?: 'Agenda en tiempo real · Confirmación inmediata' }}
                                </p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Franja de confianza sobria --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-10 pt-8 border-t border-white/10">
                <div class="bg-matte-950/60 border border-white/10 rounded-md p-3.5">
                    <p class="font-serif text-xl sm:text-2xl font-bold text-white">{{ $services->count() }}</p>
                    <p class="text-xs text-zinc-400 mt-0.5">Servicios disponibles</p>
                </div>
                <div class="bg-matte-950/60 border border-white/10 rounded-md p-3.5">
                    <p class="font-serif text-xl sm:text-2xl font-bold text-white">{{ $barbers->count() }}</p>
                    <p class="text-xs text-zinc-400 mt-0.5">{{ $barbers->count() === 1 ? 'Barbero activo' : 'Barberos activos' }}</p>
                </div>
                <div class="bg-matte-950/60 border border-white/10 rounded-md p-3.5">
                    <p class="font-serif text-xl sm:text-2xl font-bold text-white">Sin esperas</p>
                    <p class="text-xs text-zinc-400 mt-0.5">Turnos exactos sin solapes</p>
                </div>
                <div class="bg-matte-950/60 border border-white/10 rounded-md p-3.5">
                    <p class="font-serif text-xl sm:text-2xl font-bold text-white">Pago en local</p>
                    <p class="text-xs text-zinc-400 mt-0.5">Confirmación inmediata</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. SERVICIOS --}}
    <section id="servicios" class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 border-b border-white/10">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-8">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em]" style="color: var(--brand-color);">Carta de servicios</p>
                <h2 class="font-serif text-2xl sm:text-3xl font-bold text-white mt-1">Cortes, barbas y tratamientos</h2>
            </div>
            <p class="text-xs text-zinc-400">Pulsa cualquier servicio para iniciar tu reserva directamente.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse ($services as $service)
                <div class="rounded-lg border border-white/10 bg-matte-900 p-5 flex flex-col justify-between gap-4 hover:border-white/25 transition-colors duration-150">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-base font-semibold text-white leading-snug">{{ $service->name }}</h3>
                            <span class="font-serif text-lg font-bold shrink-0 text-white">{{ number_format((float) $service->price, 2, ',', '.') }} €</span>
                        </div>
                        <div class="mt-2.5 flex items-center gap-1.5 text-xs text-zinc-400">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <span>{{ $service->duration_minutes }} minutos</span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-white/10 flex items-center justify-between">
                        <span class="text-[11px] uppercase tracking-wider text-zinc-500">Pago en local</span>
                        <button
                            type="button"
                            @click="pickServiceFromShowcase({{ $service->id }})"
                            class="text-xs font-semibold text-white hover:opacity-80 inline-flex items-center gap-1 transition-opacity duration-150"
                            style="color: var(--brand-color);"
                        >
                            Reservar
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </button>
                    </div>
                </div>
            @empty
                <p class="text-sm text-zinc-400 sm:col-span-2 lg:col-span-3">No hay servicios activos publicados en este momento.</p>
            @endforelse
        </div>
    </section>

    {{-- 3. EQUIPO DE BARBEROS --}}
    <section id="equipo" class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 border-b border-white/10">
        <div class="mb-8">
            <p class="text-xs font-semibold uppercase tracking-[0.14em]" style="color: var(--brand-color);">Profesionales</p>
            <h2 class="font-serif text-2xl sm:text-3xl font-bold text-white mt-1">Nuestro equipo</h2>
            <p class="mt-2 text-sm text-zinc-400">Cada barbero gestiona su propia disponibilidad en tiempo real.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse ($barbers as $barber)
                @php
                    $barberInitials = strtoupper(collect(explode(' ', trim($barber->name)))->filter()->take(2)->map(fn ($p) => substr($p, 0, 1))->implode(''));
                @endphp
                <article class="rounded-lg border border-white/10 bg-matte-900 p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-center gap-4">
                        @if ($barber->photo_path)
                            <img
                                src="{{ asset('storage/' . $barber->photo_path) }}"
                                alt="{{ $barber->name }}"
                                class="w-14 h-14 rounded-md object-cover border border-white/15 shrink-0"
                            >
                        @else
                            {{-- TODO: imagen pendiente (subir foto del barbero desde /app/{slug}/barbers) --}}
                            <div
                                class="w-14 h-14 rounded-md border border-white/15 bg-matte-800 flex items-center justify-center font-serif text-lg font-bold text-zinc-200 shrink-0"
                                aria-hidden="true"
                            >
                                {{ $barberInitials ?: 'B' }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold text-white truncate">{{ $barber->name }}</h3>
                            <p class="text-xs text-zinc-400 mt-0.5">{{ $barber->specialty ?: 'Barbero titular' }}</p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-white/10 flex items-center justify-between">
                        <span class="text-xs text-zinc-500">Agenda disponible</span>
                        <button
                            type="button"
                            @click="pickBarberFromShowcase({{ $barber->id }})"
                            class="text-xs font-semibold inline-flex items-center gap-1 hover:opacity-80 transition-opacity duration-150"
                            style="color: var(--brand-color);"
                        >
                            Elegir barbero
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </button>
                    </div>
                </article>
            @empty
                <p class="text-sm text-zinc-400 sm:col-span-2 lg:col-span-3">No hay profesionales disponibles actualmente.</p>
            @endforelse
        </div>
    </section>

    {{-- 4. GALERÍA DE TRABAJOS (solo visible si el negocio ha subido fotos) --}}
    @if (! empty($galleryImages))
        <section id="galeria" class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 border-b border-white/10">
            <div class="mb-8">
                <p class="text-xs font-semibold uppercase tracking-[0.14em]" style="color: var(--brand-color);">Trabajos recientes</p>
                <h2 class="font-serif text-2xl sm:text-3xl font-bold text-white mt-1">Galería del salón</h2>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4">
                @foreach ($galleryImages as $idx => $imagePath)
                    <figure class="rounded-lg overflow-hidden border border-white/10 bg-matte-900 aspect-square">
                        <img
                            src="{{ asset('storage/' . $imagePath) }}"
                            alt="Trabajo realizado en {{ $tenant->name }} ({{ $idx + 1 }})"
                            loading="lazy"
                            class="w-full h-full object-cover"
                        >
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 5. RESERVA EN PASOS --}}
    <section id="reservar" class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 border-b border-white/10">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.14em]" style="color: var(--brand-color);">Reserva online paso a paso</p>
            <h2 class="font-serif text-2xl sm:text-3xl font-bold text-white mt-1">Reserva tu hora en {{ $tenant->name }}</h2>
            <p class="mt-2 text-sm text-zinc-400">Elige servicio, barbero, fecha y hora. Confirmación al instante sin llamadas.</p>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-md border border-[#B91C1C]/40 bg-[#B91C1C]/15 px-4 py-3 text-sm text-red-200">
                <p class="font-semibold mb-1">Revisa los datos de tu reserva</p>
                <ul class="list-disc pl-5 space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Indicador de pasos --}}
        <div class="grid grid-cols-4 gap-2 mb-6" role="tablist" aria-label="Pasos de reserva">
            <button
                type="button"
                @click="goToStep(1)"
                class="text-left p-3 rounded-md border transition-colors duration-150"
                :class="step === 1 ? 'bg-matte-800 border-white/40 text-white' : (selectedServiceId ? 'bg-matte-900 border-white/20 text-zinc-300' : 'bg-matte-900 border-white/10 text-zinc-500')"
            >
                <span class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Paso 1</span>
                <span class="block text-xs sm:text-sm font-semibold truncate mt-0.5">Servicio</span>
            </button>
            <button
                type="button"
                @click="if (selectedServiceId) goToStep(2)"
                :disabled="!selectedServiceId"
                class="text-left p-3 rounded-md border transition-colors duration-150 disabled:opacity-50 disabled:cursor-not-allowed"
                :class="step === 2 ? 'bg-matte-800 border-white/40 text-white' : (selectedBarberId ? 'bg-matte-900 border-white/20 text-zinc-300' : 'bg-matte-900 border-white/10 text-zinc-500')"
            >
                <span class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Paso 2</span>
                <span class="block text-xs sm:text-sm font-semibold truncate mt-0.5">Barbero</span>
            </button>
            <button
                type="button"
                @click="if (selectedServiceId && selectedBarberId) goToStep(3)"
                :disabled="!selectedServiceId || !selectedBarberId"
                class="text-left p-3 rounded-md border transition-colors duration-150 disabled:opacity-50 disabled:cursor-not-allowed"
                :class="step === 3 ? 'bg-matte-800 border-white/40 text-white' : (selectedTime ? 'bg-matte-900 border-white/20 text-zinc-300' : 'bg-matte-900 border-white/10 text-zinc-500')"
            >
                <span class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Paso 3</span>
                <span class="block text-xs sm:text-sm font-semibold truncate mt-0.5">Fecha y hora</span>
            </button>
            <button
                type="button"
                @click="if (canSubmit) goToStep(4)"
                :disabled="!canSubmit"
                class="text-left p-3 rounded-md border transition-colors duration-150 disabled:opacity-50 disabled:cursor-not-allowed"
                :class="step === 4 ? 'bg-matte-800 border-white/40 text-white' : 'bg-matte-900 border-white/10 text-zinc-500'"
            >
                <span class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Paso 4</span>
                <span class="block text-xs sm:text-sm font-semibold truncate mt-0.5">Confirmar</span>
            </button>
        </div>

        <form method="POST" action="{{ route('public.booking.store', ['tenant' => $tenant->slug]) }}">
            @csrf
            <input type="hidden" name="service_id" :value="selectedServiceId ?? ''">
            <input type="hidden" name="barber_id" :value="selectedBarberId ?? ''">
            <input type="hidden" name="date" :value="selectedDate ?? ''">
            <input type="hidden" name="start_time" :value="selectedTime ?? ''">

            <div class="grid lg:grid-cols-12 gap-6 items-start">
                {{-- Columna izquierda: paso activo --}}
                <div class="lg:col-span-8 rounded-lg border border-white/10 bg-matte-900 p-5 sm:p-6">
                    {{-- PASO 1: Servicio --}}
                    <div x-show="step === 1" class="space-y-4">
                        <div class="flex items-baseline justify-between gap-3">
                            <div>
                                <h3 class="font-serif text-xl font-bold text-white">1. Selecciona tu servicio</h3>
                                <p class="text-xs text-zinc-400 mt-0.5">Calculamos automáticamente la duración exacta de tu turno.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @forelse ($services as $service)
                                <button
                                    type="button"
                                    @click="selectService({{ $service->id }})"
                                    class="w-full text-left p-4 rounded-md border transition-colors duration-150"
                                    :style="selectedServiceId === {{ $service->id }} ? 'border-color: var(--brand-color);' : ''"
                                    :class="selectedServiceId === {{ $service->id }}
                                        ? 'bg-matte-800 text-white'
                                        : 'border-white/10 bg-matte-950/60 hover:border-white/30 text-zinc-100'"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <span class="text-sm font-semibold text-white">{{ $service->name }}</span>
                                        <span class="text-sm font-serif font-bold text-white shrink-0">{{ number_format((float) $service->price, 2, ',', '.') }} €</span>
                                    </div>
                                    <p class="mt-2 text-xs text-zinc-400">{{ $service->duration_minutes }} minutos</p>
                                </button>
                            @empty
                                <p class="text-sm text-zinc-400 col-span-2">No hay servicios activos disponibles.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- PASO 2: Barbero --}}
                    <div x-show="step === 2" x-cloak class="space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="font-serif text-xl font-bold text-white">2. Elige tu barbero</h3>
                                <p class="text-xs text-zinc-400 mt-0.5">Selecciona el profesional para consultar sus huecos libres.</p>
                            </div>
                            <button type="button" @click="goToStep(1)" class="text-xs font-medium text-zinc-400 hover:text-white transition-colors duration-150">
                                Cambiar servicio
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @forelse ($barbers as $barber)
                                <button
                                    type="button"
                                    @click="selectBarber({{ $barber->id }})"
                                    class="w-full text-left p-4 rounded-md border transition-colors duration-150 flex items-center justify-between gap-3"
                                    :style="selectedBarberId === {{ $barber->id }} ? 'border-color: var(--brand-color);' : ''"
                                    :class="selectedBarberId === {{ $barber->id }}
                                        ? 'bg-matte-800 text-white'
                                        : 'border-white/10 bg-matte-950/60 hover:border-white/30 text-zinc-100'"
                                >
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-white truncate">{{ $barber->name }}</p>
                                        <p class="text-xs text-zinc-400 truncate mt-0.5">{{ $barber->specialty ?: 'Barbero titular' }}</p>
                                    </div>
                                    <span class="w-4 h-4 rounded-full border border-white/25 shrink-0 flex items-center justify-center">
                                        <span
                                            class="w-2 h-2 rounded-full"
                                            x-show="selectedBarberId === {{ $barber->id }}"
                                            style="background-color: var(--brand-color);"
                                        ></span>
                                    </span>
                                </button>
                            @empty
                                <p class="text-sm text-zinc-400 col-span-2">No hay barberos disponibles.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- PASO 3: Fecha y hora --}}
                    <div x-show="step === 3" x-cloak class="space-y-5">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="font-serif text-xl font-bold text-white">3. Selecciona día y hora</h3>
                                <p class="text-xs text-zinc-400 mt-0.5" x-text="selectedService && selectedBarber ? (selectedService.name + ' (' + selectedService.duration_minutes + ' min) con ' + selectedBarber.name) : 'Consulta disponibilidad en tiempo real'"></p>
                            </div>
                            <button type="button" @click="goToStep(2)" class="text-xs font-medium text-zinc-400 hover:text-white transition-colors duration-150">
                                Cambiar barbero
                            </button>
                        </div>

                        <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1 -mx-1 px-1">
                            @foreach ($dates as $day)
                                <button
                                    type="button"
                                    @click="selectDate('{{ $day['value'] }}')"
                                    class="shrink-0 w-16 py-2.5 px-2 rounded-md border text-center transition-colors duration-150"
                                    :style="selectedDate === '{{ $day['value'] }}' ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: var(--brand-ink);' : ''"
                                    :class="selectedDate === '{{ $day['value'] }}'
                                        ? 'font-semibold'
                                        : 'border-white/10 bg-matte-950/60 text-zinc-200 hover:border-white/30'"
                                >
                                    <span class="block text-[11px] uppercase tracking-wide opacity-80">{{ $day['day_name'] }}</span>
                                    <span class="block text-base font-serif font-bold leading-tight mt-0.5">{{ $day['day_num'] }}</span>
                                    <span class="block text-[11px] opacity-80">{{ $day['month'] }}</span>
                                </button>
                            @endforeach
                        </div>

                        <div>
                            <template x-if="loadingSlots">
                                <p class="text-sm text-zinc-400 py-4">Consultando horas libres...</p>
                            </template>

                            <template x-if="!loadingSlots && slots.length === 0">
                                <p class="text-sm text-amber-200 bg-amber-500/10 border border-amber-500/30 rounded-md px-4 py-3">
                                    No quedan horas disponibles para este día. Prueba con otra fecha o profesional.
                                </p>
                            </template>

                            <div class="grid grid-cols-3 sm:grid-cols-5 gap-2" x-show="!loadingSlots && slots.length > 0">
                                <template x-for="slot in slots" :key="slot">
                                    <button
                                        type="button"
                                        @click="selectSlot(slot)"
                                        class="py-2.5 px-3 rounded-md border text-sm font-semibold transition-colors duration-150"
                                        :style="selectedTime === slot ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: var(--brand-ink);' : ''"
                                        :class="selectedTime === slot
                                            ? ''
                                            : 'border-white/15 bg-matte-950/60 text-zinc-100 hover:border-white/40'"
                                        x-text="slot"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- PASO 4: Datos del cliente y confirmación --}}
                    <div x-show="step === 4" x-cloak class="space-y-5">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="font-serif text-xl font-bold text-white">4. Tus datos para confirmar</h3>
                                <p class="text-xs text-zinc-400 mt-0.5">Al confirmar, bloqueamos tu franja al instante para evitar solapes.</p>
                            </div>
                            <button type="button" @click="goToStep(3)" class="text-xs font-medium text-zinc-400 hover:text-white transition-colors duration-150">
                                Cambiar hora
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="customer_name" class="block text-xs font-medium text-zinc-300 mb-1.5">Nombre y apellidos *</label>
                                <input
                                    id="customer_name"
                                    name="customer_name"
                                    type="text"
                                    required
                                    value="{{ old('customer_name') }}"
                                    placeholder="Ej. Toni Martorell"
                                    class="w-full rounded-md border border-white/15 bg-matte-950 px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-white/45 focus:outline-none"
                                >
                            </div>

                            <div>
                                <label for="customer_phone" class="block text-xs font-medium text-zinc-300 mb-1.5">Teléfono móvil *</label>
                                <input
                                    id="customer_phone"
                                    name="customer_phone"
                                    type="tel"
                                    required
                                    value="{{ old('customer_phone') }}"
                                    placeholder="Ej. 600 123 456"
                                    class="w-full rounded-md border border-white/15 bg-matte-950 px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-white/45 focus:outline-none"
                                >
                            </div>

                            <div class="sm:col-span-2">
                                <label for="customer_email" class="block text-xs font-medium text-zinc-300 mb-1.5">Correo electrónico (opcional)</label>
                                <input
                                    id="customer_email"
                                    name="customer_email"
                                    type="email"
                                    value="{{ old('customer_email') }}"
                                    placeholder="nombre@correo.com"
                                    class="w-full rounded-md border border-white/15 bg-matte-950 px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-white/45 focus:outline-none"
                                >
                            </div>

                            <div class="sm:col-span-2">
                                <label for="notes" class="block text-xs font-medium text-zinc-300 mb-1.5">Notas para el barbero (opcional)</label>
                                <textarea
                                    id="notes"
                                    name="notes"
                                    rows="2"
                                    placeholder="Preferencias de corte o indicaciones breves"
                                    class="w-full rounded-md border border-white/15 bg-matte-950 px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-white/45 focus:outline-none"
                                >{{ old('notes') }}</textarea>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-white/10">
                            <button
                                type="submit"
                                :disabled="!canSubmit"
                                class="barber-btn-primary w-full py-3.5 rounded-md text-sm sm:text-base font-semibold disabled:opacity-40 disabled:cursor-not-allowed"
                            >
                                Confirmar reserva y bloquear turno
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Columna derecha: Ticket / Resumen en vivo --}}
                <aside class="lg:col-span-4 rounded-lg border border-white/15 bg-matte-900 p-5 lg:sticky lg:top-20">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-white/10">
                        <h3 class="font-serif text-lg font-bold text-white">Tu reserva</h3>
                        <span class="text-[11px] uppercase tracking-wider font-semibold" style="color: var(--brand-color);">Pago en local</span>
                    </div>

                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-2">
                            <dt class="text-zinc-400">Servicio</dt>
                            <dd class="font-medium text-white text-right" x-text="selectedService ? selectedService.name : 'Sin seleccionar'"></dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-zinc-400">Duración</dt>
                            <dd class="font-medium text-zinc-200 text-right" x-text="selectedService ? (selectedService.duration_minutes + ' min') : '—'"></dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-zinc-400">Barbero</dt>
                            <dd class="font-medium text-white text-right" x-text="selectedBarber ? selectedBarber.name : 'Sin seleccionar'"></dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-zinc-400">Fecha</dt>
                            <dd class="font-medium text-zinc-200 text-right" x-text="selectedDate || '—'"></dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-zinc-400">Hora</dt>
                            <dd class="font-semibold text-right" style="color: var(--brand-color);" x-text="selectedTime || '—'"></dd>
                        </div>
                    </dl>

                    <div class="mt-5 pt-4 border-t border-white/10 flex items-baseline justify-between">
                        <span class="text-xs uppercase tracking-wider text-zinc-400 font-medium">Total estimado</span>
                        <span class="font-serif text-2xl font-bold text-white" x-text="selectedService ? (selectedService.price + ' €') : '0,00 €'"></span>
                    </div>

                    <p class="text-[11px] text-zinc-500 mt-4 leading-relaxed">
                        Sin pagos por adelantado. Tu franja queda bloqueada al instante para el profesional seleccionado.
                    </p>
                </aside>
            </div>

            {{-- Barra inferior móvil --}}
            <div class="sm:hidden fixed inset-x-0 bottom-0 z-30 bg-matte-950/95 backdrop-blur border-t border-white/15 px-4 py-3">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-white truncate" x-text="selectedService ? selectedService.name : 'Elige un servicio'"></p>
                        <p class="text-[11px] text-zinc-400 truncate" x-text="selectedTime ? (selectedDate + ' · ' + selectedTime + ' · ' + (selectedService?.price ?? '') + ' €') : 'Paso ' + step + ' de 4'"></p>
                    </div>
                    <template x-if="step < 4">
                        <a href="#reservar" @click="advanceMobile()" class="barber-btn-primary px-4 py-2.5 rounded-md text-xs font-semibold shrink-0">
                            Continuar
                        </a>
                    </template>
                    <template x-if="step === 4">
                        <button type="submit" :disabled="!canSubmit" class="barber-btn-primary px-4 py-2.5 rounded-md text-xs font-semibold shrink-0 disabled:opacity-40">
                            Confirmar
                        </button>
                    </template>
                </div>
            </div>
        </form>
    </section>

    {{-- 6. CONTACTO Y UBICACIÓN --}}
    <section id="contacto" class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <div class="rounded-lg border border-white/10 bg-matte-900 p-6 sm:p-10">
            <div class="grid md:grid-cols-12 gap-8 items-center">
                <div class="md:col-span-7">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em]" style="color: var(--brand-color);">Contacto y ubicación</p>
                    <h2 class="font-serif text-2xl sm:text-3xl font-bold text-white mt-1">Visítanos o escríbenos por WhatsApp</h2>
                    <p class="mt-3 text-sm text-zinc-300 leading-relaxed max-w-xl">
                        Si tienes dudas sobre algún servicio, necesitas cambiar tu cita o prefieres consultarnos directamente, estamos a tu disposición en horario comercial.
                    </p>

                    <div class="mt-6 flex flex-wrap gap-3">
                        @if ($whatsappUrl)
                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="barber-btn-primary inline-flex items-center gap-2 px-5 py-3 rounded-md text-sm font-semibold"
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
                                class="inline-flex items-center gap-2 px-5 py-3 rounded-md border border-white/15 bg-matte-950 text-sm font-medium text-zinc-100 hover:border-white/35 transition-colors duration-150"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                Llamar {{ $tenant->phone }}
                            </a>
                        @endif
                    </div>
                </div>

                <div class="md:col-span-5 rounded-lg border border-white/10 bg-matte-950 p-5 sm:p-6 space-y-4">
                    <p class="text-xs uppercase tracking-[0.12em] text-zinc-400 font-semibold">Datos del salón</p>

                    <dl class="space-y-3.5 text-sm">
                        @if ($tenant->address)
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-zinc-400 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                                </svg>
                                <div>
                                    <dt class="text-[11px] uppercase tracking-wider text-zinc-500">Dirección</dt>
                                    <dd class="text-zinc-200 mt-0.5">{{ $tenant->address }}</dd>
                                </div>
                            </div>
                        @endif

                        <div class="flex items-start gap-3">
                            <svg class="w-4 h-4 text-zinc-400 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <div>
                                <dt class="text-[11px] uppercase tracking-wider text-zinc-500">Horario</dt>
                                <dd class="text-zinc-200 mt-0.5">{{ $openingHours }}</dd>
                            </div>
                        </div>

                        @if ($tenant->phone)
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-zinc-400 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                <div>
                                    <dt class="text-[11px] uppercase tracking-wider text-zinc-500">Teléfono</dt>
                                    <dd class="text-zinc-200 mt-0.5">{{ $tenant->phone }}</dd>
                                </div>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
function barberSiteBooking(config) {
    return {
        services: config.services,
        barbers: config.barbers,
        dates: config.dates,
        slotsUrl: config.slotsUrl,
        step: 1,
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
            if (config.hasValidationErrors && this.canSubmit) {
                this.step = 4;
                this.fetchSlots();
            } else if (this.selectedServiceId && this.selectedBarberId && this.selectedDate) {
                this.fetchSlots();
            }
        },

        goToStep(target) {
            this.step = target;
            if (target === 3) {
                this.fetchSlots();
            }
        },

        pickServiceFromShowcase(id) {
            this.selectedServiceId = id;
            this.selectedTime = null;
            this.step = this.selectedBarberId ? 3 : 2;
            if (this.step === 3) {
                this.fetchSlots();
            }
            document.getElementById('reservar')?.scrollIntoView({ behavior: 'smooth' });
        },

        pickBarberFromShowcase(id) {
            this.selectedBarberId = id;
            this.selectedTime = null;
            this.step = this.selectedServiceId ? 3 : 1;
            if (this.step === 3) {
                this.fetchSlots();
            }
            document.getElementById('reservar')?.scrollIntoView({ behavior: 'smooth' });
        },

        selectService(id) {
            this.selectedServiceId = id;
            this.selectedTime = null;
            this.goToStep(2);
        },

        selectBarber(id) {
            this.selectedBarberId = id;
            this.selectedTime = null;
            this.goToStep(3);
        },

        selectDate(date) {
            this.selectedDate = date;
            this.selectedTime = null;
            this.fetchSlots();
        },

        selectSlot(slot) {
            this.selectedTime = slot;
            this.goToStep(4);
        },

        advanceMobile() {
            if (this.step === 1 && this.selectedServiceId) {
                this.goToStep(2);
            } else if (this.step === 2 && this.selectedBarberId) {
                this.goToStep(3);
            } else if (this.step === 3 && this.selectedTime) {
                this.goToStep(4);
            }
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
