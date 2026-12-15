@extends('layouts.nails', ['tenant' => $tenant])

@section('title', $tenant->name . ' · Salón de uñas y estética · Cita online')
@section('description', $tenant->hero_subtitle ?: 'Reserva tu cita online en ' . $tenant->name . '. Elige tratamiento, especialista y hora disponible al instante.')

@section('header')
    <header class="sticky top-0 z-30 bg-cream-50/95 backdrop-blur border-b border-nude-200/80">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="#inicio" class="flex items-center gap-3 min-w-0">
                @if ($tenant->logo_path)
                    <img
                        src="{{ asset('storage/' . $tenant->logo_path) }}"
                        alt="{{ $tenant->name }}"
                        class="w-10 h-10 rounded-full object-cover border border-champagne-500/40 shrink-0"
                    >
                @else
                    <span
                        class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 border border-champagne-500/40 shadow-sm"
                        style="background-color: var(--brand-color); color: var(--brand-ink);"
                        aria-hidden="true"
                    >
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3l2.2 6.2L20.5 11.5l-6.3 2.3L12 20l-2.2-6.2-6.3-2.3 6.3-2.3L12 3z"/>
                        </svg>
                    </span>
                @endif
                <div class="min-w-0">
                    <span class="font-nails-editorial font-bold text-espresso-900 text-lg sm:text-xl leading-none block truncate">{{ $tenant->name }}</span>
                    @if ($tenant->address)
                        <span class="text-[11px] text-champagne-600 font-medium tracking-wide block truncate mt-1">{{ $tenant->address }}</span>
                    @endif
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-xs font-semibold uppercase tracking-[0.08em] text-espresso-600">
                <a href="#servicios" class="hover:text-espresso-900 transition-colors duration-150">Tratamientos</a>
                <a href="#equipo" class="hover:text-espresso-900 transition-colors duration-150">Especialistas</a>
                @if (! empty($galleryImages))
                    <a href="#galeria" class="hover:text-espresso-900 transition-colors duration-150">Galería</a>
                @endif
                <a href="#reservar" class="hover:text-espresso-900 transition-colors duration-150">Reservar</a>
                <a href="#contacto" class="hover:text-espresso-900 transition-colors duration-150">Contacto</a>
            </nav>

            <a
                href="#reservar"
                class="nails-btn-primary inline-flex items-center gap-2 font-semibold text-xs sm:text-sm px-4 py-2.5 rounded-full shrink-0 shadow-sm"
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
        'category' => $s->category,
        'category_label' => $categories[$s->category] ?? $s->category,
        'duration_minutes' => $s->duration_minutes,
        'price' => number_format((float) $s->price, 2, ',', '.'),
    ])->values();

    $specialistsData = $specialists->map(fn ($sp) => [
        'id' => $sp->id,
        'name' => $sp->name,
        'specialty' => $sp->specialty ?: 'Especialista en uñas y estética',
        'photo_url' => $sp->photo_path ? asset('storage/' . $sp->photo_path) : null,
        'initials' => strtoupper(collect(explode(' ', trim($sp->name)))->filter()->take(2)->map(fn ($p) => substr($p, 0, 1))->implode('')),
    ])->values();

    $featuredService = $services->first();
    $heroTitle = $tenant->hero_title ?: ('Manicura de autor, acrílico y estética en ' . $tenant->name);
    $heroSubtitle = $tenant->hero_subtitle ?: 'Explora nuestra carta de tratamientos, elige a tu especialista y reserva tu turno online al instante sin llamadas.';
    $openingHours = $tenant->opening_hours ?: 'Lun–Sáb · 09:30 – 14:00 · 15:30 – 20:00';
@endphp

<div
    x-data="nailsSiteBooking({
        services: @js($servicesData),
        specialists: @js($specialistsData),
        dates: @js($dates),
        slotsUrl: @js(route('public.nails.slots', ['tenant' => $tenant->slug])),
        initialServiceId: @js(old('service_id') ? (int) old('service_id') : null),
        initialSpecialistId: @js(old('specialist_id') ? (int) old('specialist_id') : ($specialists->count() === 1 ? $specialists->first()->id : null)),
        initialDate: @js(old('date', $dates[0]['value'] ?? now()->format('Y-m-d'))),
        initialTime: @js(old('start_time')),
        initialNotes: @js(old('notes', '')),
        hasValidationErrors: @js($errors->any()),
    })"
    x-init="init()"
    class="pb-24 sm:pb-0"
>
    {{-- 1. PORTADA / HERO --}}
    <section id="inicio" class="relative overflow-hidden bg-gradient-to-br from-cream-50 via-nude-50 to-cream-100 border-b border-nude-200/80 nails-dots">
        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 lg:py-20">
            <div class="grid lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                <div class="lg:col-span-7 text-left">
                    <div class="inline-flex items-center gap-2 rounded-full border border-champagne-500/35 bg-white/90 px-3.5 py-1.5 text-xs font-semibold text-nude-600 mb-5 shadow-sm">
                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: var(--brand-color);"></span>
                        <span>{{ $openingHours }}</span>
                    </div>

                    <h1 class="font-nails-editorial text-3xl sm:text-5xl font-bold tracking-tight leading-[1.1] text-espresso-900">
                        {{ $heroTitle }}
                    </h1>

                    <p class="mt-4 text-espresso-600 text-sm sm:text-base leading-relaxed max-w-xl">
                        {{ $heroSubtitle }}
                    </p>

                    <div class="mt-7 flex flex-col sm:flex-row gap-3">
                        <a
                            href="#reservar"
                            class="nails-btn-primary inline-flex items-center justify-center gap-2 font-semibold text-sm sm:text-base px-6 py-3.5 rounded-full shadow-sm"
                        >
                            Ver tratamientos y reservar
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/>
                            </svg>
                        </a>
                        <a
                            href="#servicios"
                            class="inline-flex items-center justify-center gap-2 border border-nude-200 bg-white hover:bg-nude-50 text-espresso-900 font-semibold text-sm sm:text-base px-6 py-3.5 rounded-full transition-colors duration-150"
                        >
                            Explorar carta
                        </a>
                    </div>
                </div>

                {{-- Imagen principal del negocio o marcador neutral --}}
                <div class="lg:col-span-5">
                    @if ($tenant->hero_image_path)
                        <div class="relative rounded-3xl overflow-hidden border border-champagne-500/35 bg-nude-100 aspect-[4/3] shadow-lg">
                            <img
                                src="{{ asset('storage/' . $tenant->hero_image_path) }}"
                                alt="{{ $tenant->name }}"
                                class="w-full h-full object-cover"
                            >
                            @if ($featuredService)
                                <div class="absolute inset-x-4 bottom-4 bg-white/95 backdrop-blur rounded-2xl p-3.5 border border-champagne-200 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-champagne-600">Destacado</p>
                                        <p class="font-semibold text-sm text-espresso-900 truncate">{{ $featuredService->name }}</p>
                                    </div>
                                    <span class="font-nails-editorial text-xl font-bold shrink-0" style="color: var(--brand-color);">{{ number_format((float) $featuredService->price, 2, ',', '.') }} €</span>
                                </div>
                            @endif
                        </div>
                    @else
                        {{-- TODO: imagen pendiente (subir imagen principal de portada desde /app/{slug}/profile) --}}
                        <div class="rounded-3xl border border-champagne-500/35 bg-gradient-to-br from-white via-nude-50 to-cream-100 aspect-[4/3] p-6 sm:p-8 flex flex-col justify-between relative overflow-hidden shadow-md">
                            <div class="absolute inset-0 nails-dots opacity-80 pointer-events-none" aria-hidden="true"></div>
                            <div class="relative flex items-center justify-between gap-3">
                                <span class="text-[11px] font-semibold uppercase tracking-[0.14em] text-champagne-600">Uñas y estética · Cita online</span>
                                <span
                                    class="w-9 h-9 rounded-full flex items-center justify-center border border-champagne-500/35 shrink-0"
                                    style="background-color: var(--brand-color); color: var(--brand-ink);"
                                    aria-hidden="true"
                                >
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 3l2.2 6.2L20.5 11.5l-6.3 2.3L12 20l-2.2-6.2-6.3-2.3 6.3-2.3L12 3z"/>
                                    </svg>
                                </span>
                            </div>

                            <div class="relative space-y-4">
                                <div>
                                    <p class="font-nails-editorial text-2xl sm:text-3xl font-bold text-espresso-900">{{ $tenant->name }}</p>
                                    <p class="mt-1 text-xs text-espresso-600">
                                        {{ $tenant->address ?: 'Agenda en tiempo real · Confirmación inmediata' }}
                                    </p>
                                </div>

                                @if ($featuredService)
                                    <div class="bg-white/95 rounded-2xl p-3.5 border border-nude-200 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-champagne-600">Tratamiento destacado</p>
                                            <p class="font-semibold text-sm text-espresso-900 truncate">{{ $featuredService->name }}</p>
                                        </div>
                                        <span class="font-nails-editorial text-xl font-bold shrink-0" style="color: var(--brand-color);">{{ number_format((float) $featuredService->price, 2, ',', '.') }} €</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Franja de confianza editorial --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-10 pt-8 border-t border-nude-200/80">
                <div class="bg-white/85 border border-nude-200/80 rounded-2xl p-3.5">
                    <p class="font-nails-editorial text-xl sm:text-2xl font-bold text-espresso-900">{{ $services->count() }}</p>
                    <p class="text-xs text-espresso-600 mt-0.5">Tratamientos activos</p>
                </div>
                <div class="bg-white/85 border border-nude-200/80 rounded-2xl p-3.5">
                    <p class="font-nails-editorial text-xl sm:text-2xl font-bold text-espresso-900">{{ $specialists->count() }}</p>
                    <p class="text-xs text-espresso-600 mt-0.5">{{ $specialists->count() === 1 ? 'Especialista activa' : 'Especialistas activas' }}</p>
                </div>
                <div class="bg-white/85 border border-nude-200/80 rounded-2xl p-3.5">
                    <p class="font-nails-editorial text-xl sm:text-2xl font-bold text-champagne-600">Sin esperas</p>
                    <p class="text-xs text-espresso-600 mt-0.5">Turnos exactos sin solapes</p>
                </div>
                <div class="bg-white/85 border border-nude-200/80 rounded-2xl p-3.5">
                    <p class="font-nails-editorial text-xl sm:text-2xl font-bold text-espresso-900">Pago en salón</p>
                    <p class="text-xs text-espresso-600 mt-0.5">Confirmación inmediata</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. CARTA DE TRATAMIENTOS --}}
    <section id="servicios" class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 border-b border-nude-200/70">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-champagne-600">Carta de tratamientos</p>
                <h2 class="font-nails-editorial text-2xl sm:text-4xl font-bold text-espresso-900 mt-1">Manicura, pedicura, acrílico y diseño</h2>
            </div>

            <div class="flex flex-wrap gap-1.5 bg-cream-100 p-1 rounded-full border border-nude-200/80 text-xs self-start md:self-auto">
                <button
                    type="button"
                    @click="showcaseCategory = 'all'"
                    class="px-3.5 py-1.5 rounded-full font-semibold transition-colors duration-150"
                    :class="showcaseCategory === 'all' ? 'bg-espresso-900 text-cream-50' : 'text-espresso-600 hover:text-espresso-900'"
                >
                    Todos
                </button>
                @foreach ($categories as $key => $label)
                    <button
                        type="button"
                        @click="showcaseCategory = '{{ $key }}'"
                        class="px-3.5 py-1.5 rounded-full font-semibold transition-colors duration-150"
                        :class="showcaseCategory === '{{ $key }}' ? 'bg-espresso-900 text-cream-50' : 'text-espresso-600 hover:text-espresso-900'"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse ($services as $service)
                <article
                    x-show="showcaseCategory === 'all' || showcaseCategory === '{{ $service->category }}'"
                    class="rounded-2xl border border-nude-200/80 bg-white p-5 flex flex-col justify-between gap-4 hover:border-champagne-500/70 hover:shadow-sm transition-all duration-150"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-nude-100 text-nude-600 border border-nude-200/80">
                                {{ $categories[$service->category] ?? $service->category }}
                            </span>
                            <span class="font-nails-editorial text-xl font-bold text-espresso-900 shrink-0">{{ number_format((float) $service->price, 2, ',', '.') }} €</span>
                        </div>

                        <h3 class="text-base font-semibold text-espresso-900 leading-snug">{{ $service->name }}</h3>

                        <div class="mt-2.5 flex items-center gap-1.5 text-xs text-espresso-600">
                            <svg class="w-3.5 h-3.5 text-champagne-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <span>{{ $service->duration_minutes }} minutos</span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-nude-100 flex items-center justify-between">
                        <span class="text-[11px] uppercase tracking-wider text-espresso-600/80">Pago en salón</span>
                        <button
                            type="button"
                            @click="pickServiceFromShowcase({{ $service->id }})"
                            class="text-xs font-bold inline-flex items-center gap-1 hover:opacity-80 transition-opacity duration-150"
                            style="color: var(--brand-color);"
                        >
                            Reservar
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </button>
                    </div>
                </article>
            @empty
                <p class="text-sm text-espresso-600 sm:col-span-2 lg:col-span-3">No hay tratamientos activos publicados en este momento.</p>
            @endforelse
        </div>
    </section>

    {{-- 3. EQUIPO DE ESPECIALISTAS --}}
    <section id="equipo" class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 border-b border-nude-200/70">
        <div class="mb-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-champagne-600">Equipo</p>
            <h2 class="font-nails-editorial text-2xl sm:text-4xl font-bold text-espresso-900 mt-1">Nuestras especialistas</h2>
            <p class="mt-2 text-sm text-espresso-600">Cada profesional gestiona su propia agenda en tiempo real para ofrecerte la máxima puntualidad.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse ($specialists as $specialist)
                @php
                    $specialistInitials = strtoupper(collect(explode(' ', trim($specialist->name)))->filter()->take(2)->map(fn ($p) => substr($p, 0, 1))->implode(''));
                @endphp
                <article class="rounded-2xl border border-nude-200/80 bg-white p-5 flex flex-col justify-between gap-4 hover:border-champagne-500/70 transition-colors duration-150">
                    <div class="flex items-center gap-4">
                        @if ($specialist->photo_path)
                            <img
                                src="{{ asset('storage/' . $specialist->photo_path) }}"
                                alt="{{ $specialist->name }}"
                                class="w-14 h-14 rounded-full object-cover border border-champagne-500/40 shrink-0"
                            >
                        @else
                            {{-- TODO: imagen pendiente (subir foto de la especialista desde /app/{slug}/nail-specialists) --}}
                            <div
                                class="w-14 h-14 rounded-full border border-champagne-500/40 bg-gradient-to-br from-nude-100 to-champagne-200 flex items-center justify-center font-nails-editorial text-lg font-bold text-espresso-900 shrink-0"
                                aria-hidden="true"
                            >
                                {{ $specialistInitials ?: 'E' }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold text-espresso-900 truncate">{{ $specialist->name }}</h3>
                            <p class="text-xs text-nude-600 font-medium mt-0.5">{{ $specialist->specialty ?: 'Especialista en uñas y estética' }}</p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-nude-100 flex items-center justify-between">
                        <span class="text-xs text-espresso-600">Agenda disponible</span>
                        <button
                            type="button"
                            @click="pickSpecialistFromShowcase({{ $specialist->id }})"
                            class="text-xs font-bold inline-flex items-center gap-1 hover:opacity-80 transition-opacity duration-150"
                            style="color: var(--brand-color);"
                        >
                            Elegir especialista
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </button>
                    </div>
                </article>
            @empty
                <p class="text-sm text-espresso-600 sm:col-span-2 lg:col-span-3">No hay especialistas disponibles actualmente.</p>
            @endforelse
        </div>
    </section>

    {{-- 4. GALERÍA DE TRABAJOS (solo visible si el negocio ha subido fotos) --}}
    @if (! empty($galleryImages))
        <section id="galeria" class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 border-b border-nude-200/70">
            <div class="mb-8">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-champagne-600">Trabajos recientes</p>
                <h2 class="font-nails-editorial text-2xl sm:text-4xl font-bold text-espresso-900 mt-1">Galería del salón</h2>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4">
                @foreach ($galleryImages as $idx => $imagePath)
                    <figure class="rounded-2xl overflow-hidden border border-nude-200/80 bg-nude-50 aspect-square">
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
    <section id="reservar" class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 border-b border-nude-200/70">
        <div class="mb-6">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-champagne-600">Cita online en 4 pasos</p>
            <h2 class="font-nails-editorial text-2xl sm:text-4xl font-bold text-espresso-900 mt-1">Reserva tu momento en {{ $tenant->name }}</h2>
            <p class="mt-2 text-sm text-espresso-600">Elige tratamiento, especialista, fecha y hora libre. Tu turno queda bloqueado al instante.</p>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-[#B91C1C]/30 bg-rose-50 px-4 py-3 text-sm text-[#B91C1C]">
                <p class="font-semibold mb-1">Revisa los datos de tu cita</p>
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
                class="text-left p-3 rounded-2xl border transition-colors duration-150"
                :class="step === 1 ? 'bg-white border-champagne-500 text-espresso-900 shadow-sm' : (selectedServiceId ? 'bg-nude-50 border-nude-300 text-espresso-900' : 'bg-cream-100/70 border-nude-200/70 text-espresso-600')"
            >
                <span class="block text-[10px] font-bold uppercase tracking-wider text-champagne-600">Paso 1</span>
                <span class="block text-xs sm:text-sm font-bold truncate mt-0.5">Tratamiento</span>
            </button>
            <button
                type="button"
                @click="if (selectedServiceId) goToStep(2)"
                :disabled="!selectedServiceId"
                class="text-left p-3 rounded-2xl border transition-colors duration-150 disabled:opacity-50 disabled:cursor-not-allowed"
                :class="step === 2 ? 'bg-white border-champagne-500 text-espresso-900 shadow-sm' : (selectedSpecialistId ? 'bg-nude-50 border-nude-300 text-espresso-900' : 'bg-cream-100/70 border-nude-200/70 text-espresso-600')"
            >
                <span class="block text-[10px] font-bold uppercase tracking-wider text-champagne-600">Paso 2</span>
                <span class="block text-xs sm:text-sm font-bold truncate mt-0.5">Especialista</span>
            </button>
            <button
                type="button"
                @click="if (selectedServiceId && selectedSpecialistId) goToStep(3)"
                :disabled="!selectedServiceId || !selectedSpecialistId"
                class="text-left p-3 rounded-2xl border transition-colors duration-150 disabled:opacity-50 disabled:cursor-not-allowed"
                :class="step === 3 ? 'bg-white border-champagne-500 text-espresso-900 shadow-sm' : (selectedTime ? 'bg-nude-50 border-nude-300 text-espresso-900' : 'bg-cream-100/70 border-nude-200/70 text-espresso-600')"
            >
                <span class="block text-[10px] font-bold uppercase tracking-wider text-champagne-600">Paso 3</span>
                <span class="block text-xs sm:text-sm font-bold truncate mt-0.5">Fecha y hora</span>
            </button>
            <button
                type="button"
                @click="if (canSubmit) goToStep(4)"
                :disabled="!canSubmit"
                class="text-left p-3 rounded-2xl border transition-colors duration-150 disabled:opacity-50 disabled:cursor-not-allowed"
                :class="step === 4 ? 'bg-white border-champagne-500 text-espresso-900 shadow-sm' : 'bg-cream-100/70 border-nude-200/70 text-espresso-600'"
            >
                <span class="block text-[10px] font-bold uppercase tracking-wider text-champagne-600">Paso 4</span>
                <span class="block text-xs sm:text-sm font-bold truncate mt-0.5">Confirmar</span>
            </button>
        </div>

        <form method="POST" action="{{ route('public.nails.store', ['tenant' => $tenant->slug]) }}">
            @csrf
            <input type="hidden" name="service_id" :value="selectedServiceId ?? ''">
            <input type="hidden" name="specialist_id" :value="selectedSpecialistId ?? ''">
            <input type="hidden" name="date" :value="selectedDate ?? ''">
            <input type="hidden" name="start_time" :value="selectedTime ?? ''">

            <div class="grid lg:grid-cols-12 gap-6 items-start">
                {{-- Columna izquierda: paso activo --}}
                <div class="lg:col-span-8 rounded-3xl border border-nude-200/80 bg-white p-5 sm:p-6 shadow-sm">
                    {{-- PASO 1: Tratamiento --}}
                    <div x-show="step === 1" class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="font-nails-editorial text-2xl font-bold text-espresso-900">1. Selecciona tu tratamiento</h3>
                                <p class="text-xs text-espresso-600 mt-0.5">Calculamos automáticamente la duración exacta para tu cita.</p>
                            </div>

                            <div class="flex flex-wrap gap-1.5 bg-cream-100 p-1 rounded-full border border-nude-200/70 text-xs">
                                <button
                                    type="button"
                                    @click="bookingCategory = 'all'"
                                    class="px-3 py-1 rounded-full font-semibold transition-colors duration-150"
                                    :class="bookingCategory === 'all' ? 'bg-espresso-900 text-cream-50' : 'text-espresso-600 hover:text-espresso-900'"
                                >
                                    Todos
                                </button>
                                @foreach ($categories as $key => $label)
                                    <button
                                        type="button"
                                        @click="bookingCategory = '{{ $key }}'"
                                        class="px-3 py-1 rounded-full font-semibold transition-colors duration-150"
                                        :class="bookingCategory === '{{ $key }}' ? 'bg-espresso-900 text-cream-50' : 'text-espresso-600 hover:text-espresso-900'"
                                    >
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @forelse ($services as $service)
                                <button
                                    type="button"
                                    x-show="bookingCategory === 'all' || bookingCategory === '{{ $service->category }}'"
                                    @click="selectService({{ $service->id }})"
                                    class="w-full text-left p-4 rounded-2xl border transition-colors duration-150"
                                    :style="selectedServiceId === {{ $service->id }} ? 'border-color: var(--brand-color);' : ''"
                                    :class="selectedServiceId === {{ $service->id }}
                                        ? 'bg-nude-50 text-espresso-900 shadow-sm'
                                        : 'border-nude-200/80 bg-cream-50/60 hover:border-champagne-500/70 text-espresso-900'"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <span class="text-sm font-semibold text-espresso-900">{{ $service->name }}</span>
                                        <span class="text-base font-nails-editorial font-bold text-espresso-900 shrink-0">{{ number_format((float) $service->price, 2, ',', '.') }} €</span>
                                    </div>
                                    <div class="mt-2 flex items-center justify-between text-xs text-espresso-600">
                                        <span>{{ $categories[$service->category] ?? $service->category }}</span>
                                        <span>{{ $service->duration_minutes }} min</span>
                                    </div>
                                </button>
                            @empty
                                <p class="text-sm text-espresso-600 col-span-2">No hay tratamientos activos disponibles.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- PASO 2: Especialista --}}
                    <div x-show="step === 2" x-cloak class="space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="font-nails-editorial text-2xl font-bold text-espresso-900">2. Elige a tu especialista</h3>
                                <p class="text-xs text-espresso-600 mt-0.5">Selecciona la profesional para consultar sus turnos libres.</p>
                            </div>
                            <button type="button" @click="goToStep(1)" class="text-xs font-bold text-nude-600 hover:text-espresso-900 transition-colors duration-150">
                                Cambiar tratamiento
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @forelse ($specialists as $specialist)
                                @php
                                    $stepInitials = strtoupper(collect(explode(' ', trim($specialist->name)))->filter()->take(2)->map(fn ($p) => substr($p, 0, 1))->implode(''));
                                @endphp
                                <button
                                    type="button"
                                    @click="selectSpecialist({{ $specialist->id }})"
                                    class="w-full text-left p-4 rounded-2xl border transition-colors duration-150 flex items-center justify-between gap-3"
                                    :style="selectedSpecialistId === {{ $specialist->id }} ? 'border-color: var(--brand-color);' : ''"
                                    :class="selectedSpecialistId === {{ $specialist->id }}
                                        ? 'bg-nude-50 text-espresso-900 shadow-sm'
                                        : 'border-nude-200/80 bg-cream-50/60 hover:border-champagne-500/70 text-espresso-900'"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if ($specialist->photo_path)
                                            <img
                                                src="{{ asset('storage/' . $specialist->photo_path) }}"
                                                alt="{{ $specialist->name }}"
                                                class="w-10 h-10 rounded-full object-cover border border-champagne-500/35 shrink-0"
                                            >
                                        @else
                                            <span class="w-10 h-10 rounded-full bg-gradient-to-br from-nude-100 to-champagne-200 border border-champagne-500/35 flex items-center justify-center font-nails-editorial font-bold text-sm text-espresso-900 shrink-0" aria-hidden="true">
                                                {{ $stepInitials ?: 'E' }}
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-espresso-900 truncate">{{ $specialist->name }}</p>
                                            <p class="text-xs text-espresso-600 truncate mt-0.5">{{ $specialist->specialty ?: 'Especialista en uñas y estética' }}</p>
                                        </div>
                                    </div>
                                    <span class="w-4 h-4 rounded-full border border-nude-300 shrink-0 flex items-center justify-center">
                                        <span
                                            class="w-2 h-2 rounded-full"
                                            x-show="selectedSpecialistId === {{ $specialist->id }}"
                                            style="background-color: var(--brand-color);"
                                        ></span>
                                    </span>
                                </button>
                            @empty
                                <p class="text-sm text-espresso-600 col-span-2">No hay especialistas disponibles.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- PASO 3: Fecha y hora --}}
                    <div x-show="step === 3" x-cloak class="space-y-5">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="font-nails-editorial text-2xl font-bold text-espresso-900">3. Selecciona fecha y turno</h3>
                                <p class="text-xs text-espresso-600 mt-0.5" x-text="selectedService && selectedSpecialist ? (selectedService.name + ' (' + selectedService.duration_minutes + ' min) con ' + selectedSpecialist.name) : 'Consulta disponibilidad en tiempo real'"></p>
                            </div>
                            <button type="button" @click="goToStep(2)" class="text-xs font-bold text-nude-600 hover:text-espresso-900 transition-colors duration-150">
                                Cambiar especialista
                            </button>
                        </div>

                        <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1 -mx-1 px-1">
                            @foreach ($dates as $day)
                                <button
                                    type="button"
                                    @click="selectDate('{{ $day['value'] }}')"
                                    class="shrink-0 w-16 py-2.5 px-2 rounded-2xl border text-center transition-colors duration-150"
                                    :style="selectedDate === '{{ $day['value'] }}' ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: var(--brand-ink);' : ''"
                                    :class="selectedDate === '{{ $day['value'] }}'
                                        ? 'font-semibold shadow-sm'
                                        : 'border-nude-200 bg-cream-50 text-espresso-900 hover:border-champagne-500'"
                                >
                                    <span class="block text-[10px] uppercase tracking-wide opacity-80">{{ $day['day_name'] }}</span>
                                    <span class="block text-lg font-nails-editorial font-bold leading-tight mt-0.5">{{ $day['day_num'] }}</span>
                                    <span class="block text-[10px] opacity-80">{{ $day['month'] }}</span>
                                </button>
                            @endforeach
                        </div>

                        <div>
                            <template x-if="loadingSlots">
                                <p class="text-sm text-espresso-600 py-4">Consultando turnos libres...</p>
                            </template>

                            <template x-if="!loadingSlots && slots.length === 0">
                                <p class="text-sm text-[#B45309] bg-amber-50 border border-amber-200 rounded-2xl px-4 py-3">
                                    No quedan turnos disponibles para este día. Prueba con otra fecha o especialista.
                                </p>
                            </template>

                            <div class="grid grid-cols-3 sm:grid-cols-5 gap-2" x-show="!loadingSlots && slots.length > 0">
                                <template x-for="slot in slots" :key="slot">
                                    <button
                                        type="button"
                                        @click="selectSlot(slot)"
                                        class="py-2.5 px-3 rounded-xl border text-sm font-semibold transition-colors duration-150"
                                        :style="selectedTime === slot ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: var(--brand-ink);' : ''"
                                        :class="selectedTime === slot
                                            ? 'shadow-sm'
                                            : 'border-nude-200 bg-nude-50/70 text-espresso-900 hover:border-espresso-900'"
                                        x-text="slot"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- PASO 4: Datos de la clienta y confirmación --}}
                    <div x-show="step === 4" x-cloak class="space-y-5">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="font-nails-editorial text-2xl font-bold text-espresso-900">4. Tus datos para confirmar</h3>
                                <p class="text-xs text-espresso-600 mt-0.5">Al confirmar, bloqueamos tu turno al instante para evitar solapes.</p>
                            </div>
                            <button type="button" @click="goToStep(3)" class="text-xs font-bold text-nude-600 hover:text-espresso-900 transition-colors duration-150">
                                Cambiar hora
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="customer_name" class="block text-xs font-bold text-espresso-900 mb-1.5">Nombre y apellidos *</label>
                                <input
                                    id="customer_name"
                                    name="customer_name"
                                    type="text"
                                    required
                                    value="{{ old('customer_name') }}"
                                    placeholder="Ej. Laura Puig"
                                    class="w-full rounded-xl border border-nude-200 bg-cream-50 px-3.5 py-2.5 text-sm text-espresso-900 placeholder-espresso-600/50 focus:border-champagne-500 focus:outline-none"
                                >
                            </div>

                            <div>
                                <label for="customer_phone" class="block text-xs font-bold text-espresso-900 mb-1.5">Teléfono / WhatsApp *</label>
                                <input
                                    id="customer_phone"
                                    name="customer_phone"
                                    type="tel"
                                    required
                                    value="{{ old('customer_phone') }}"
                                    placeholder="Ej. 600 123 456"
                                    class="w-full rounded-xl border border-nude-200 bg-cream-50 px-3.5 py-2.5 text-sm text-espresso-900 placeholder-espresso-600/50 focus:border-champagne-500 focus:outline-none"
                                >
                            </div>

                            <div class="sm:col-span-2">
                                <label for="customer_email" class="block text-xs font-bold text-espresso-900 mb-1.5">Correo electrónico (opcional)</label>
                                <input
                                    id="customer_email"
                                    name="customer_email"
                                    type="email"
                                    value="{{ old('customer_email') }}"
                                    placeholder="nombre@correo.com"
                                    class="w-full rounded-xl border border-nude-200 bg-cream-50 px-3.5 py-2.5 text-sm text-espresso-900 placeholder-espresso-600/50 focus:border-champagne-500 focus:outline-none"
                                >
                            </div>

                            <div class="sm:col-span-2">
                                <p class="text-xs font-bold text-espresso-900 mb-2">Preferencias rápidas (opcional)</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach (['Forma almendrada', 'Tonos nude / milky', 'Francesa micro', 'Necesito retirada previa', 'Cutícula sensible'] as $pref)
                                        <button
                                            type="button"
                                            @click="togglePreference('{{ $pref }}')"
                                            class="text-xs font-semibold px-3 py-1.5 rounded-full border transition-colors duration-150"
                                            :class="hasPreference('{{ $pref }}')
                                                ? 'border-champagne-500 bg-nude-100 text-espresso-900'
                                                : 'border-nude-200 bg-cream-50 text-espresso-600 hover:border-champagne-500'"
                                        >
                                            {{ $pref }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="notes" class="block text-xs font-bold text-espresso-900 mb-1.5">Notas o idea de diseño (opcional)</label>
                                <textarea
                                    id="notes"
                                    name="notes"
                                    rows="2"
                                    x-model="notes"
                                    placeholder="Retirada previa de semipermanente o referencia de diseño"
                                    class="w-full rounded-xl border border-nude-200 bg-cream-50 px-3.5 py-2.5 text-sm text-espresso-900 placeholder-espresso-600/50 focus:border-champagne-500 focus:outline-none"
                                ></textarea>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-nude-100">
                            <button
                                type="submit"
                                :disabled="!canSubmit"
                                class="nails-btn-primary w-full py-3.5 rounded-full text-sm sm:text-base font-bold shadow-sm disabled:opacity-40 disabled:cursor-not-allowed"
                            >
                                Confirmar cita y bloquear turno
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Columna derecha: Ticket Resumen en vivo --}}
                <aside class="lg:col-span-4 rounded-3xl border border-champagne-500/40 bg-white p-5 sm:p-6 shadow-sm lg:sticky lg:top-20">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-nude-100">
                        <h3 class="font-nails-editorial text-2xl font-bold text-espresso-900">Tu cita</h3>
                        <span class="text-[11px] uppercase tracking-wider font-bold text-champagne-600">Pago en salón</span>
                    </div>

                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-2">
                            <dt class="text-espresso-600">Tratamiento</dt>
                            <dd class="font-semibold text-espresso-900 text-right" x-text="selectedService ? selectedService.name : 'Sin seleccionar'"></dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-espresso-600">Duración</dt>
                            <dd class="font-semibold text-espresso-900 text-right" x-text="selectedService ? (selectedService.duration_minutes + ' min') : '—'"></dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-espresso-600">Especialista</dt>
                            <dd class="font-semibold text-espresso-900 text-right" x-text="selectedSpecialist ? selectedSpecialist.name : 'Sin seleccionar'"></dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-espresso-600">Fecha</dt>
                            <dd class="font-semibold text-espresso-900 text-right" x-text="selectedDate || '—'"></dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-espresso-600">Turno</dt>
                            <dd class="font-bold text-right" style="color: var(--brand-color);" x-text="selectedTime || '—'"></dd>
                        </div>
                    </dl>

                    <div class="mt-5 pt-4 border-t border-nude-100 flex items-baseline justify-between">
                        <span class="text-xs uppercase tracking-wider text-espresso-600 font-bold">Total estimado</span>
                        <span class="font-nails-editorial text-3xl font-bold text-champagne-600" x-text="selectedService ? (selectedService.price + ' €') : '0,00 €'"></span>
                    </div>

                    <p class="text-[11px] text-espresso-600/80 mt-4 leading-relaxed">
                        Sin pagos por adelantado. Tu turno se bloquea automáticamente en la agenda de tu especialista.
                    </p>
                </aside>
            </div>

            {{-- Barra inferior móvil --}}
            <div class="sm:hidden fixed inset-x-0 bottom-0 z-30 bg-cream-50/95 backdrop-blur border-t border-nude-200 px-4 py-3">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-espresso-900 truncate" x-text="selectedService ? selectedService.name : 'Elige un tratamiento'"></p>
                        <p class="text-[11px] text-espresso-600 truncate" x-text="selectedTime ? (selectedDate + ' · ' + selectedTime + ' · ' + (selectedService?.price ?? '') + ' €') : 'Paso ' + step + ' de 4'"></p>
                    </div>
                    <template x-if="step < 4">
                        <a href="#reservar" @click="advanceMobile()" class="nails-btn-primary px-4 py-2.5 rounded-full text-xs font-bold shrink-0">
                            Continuar
                        </a>
                    </template>
                    <template x-if="step === 4">
                        <button type="submit" :disabled="!canSubmit" class="nails-btn-primary px-4 py-2.5 rounded-full text-xs font-bold shrink-0 disabled:opacity-40">
                            Confirmar
                        </button>
                    </template>
                </div>
            </div>
        </form>
    </section>

    {{-- 6. CONTACTO Y UBICACIÓN --}}
    <section id="contacto" class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <div class="rounded-3xl bg-espresso-900 text-cream-50 p-6 sm:p-10 shadow-sm">
            <div class="grid md:grid-cols-12 gap-8 items-center">
                <div class="md:col-span-7">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-champagne-400">Contacto y ubicación</p>
                    <h2 class="font-nails-editorial text-2xl sm:text-4xl font-bold text-white mt-1">Visítanos o escríbenos por WhatsApp</h2>
                    <p class="mt-3 text-sm text-cream-200/85 leading-relaxed max-w-xl">
                        Si tienes dudas sobre un tratamiento, retirada previa o diseño personalizado, nuestro equipo te atiende directamente en horario comercial.
                    </p>

                    <div class="mt-6 flex flex-wrap gap-3">
                        @if ($whatsappUrl)
                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 bg-champagne-500 hover:bg-champagne-400 text-espresso-900 px-5 py-3 rounded-full text-sm font-bold transition-colors duration-150"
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
                                class="inline-flex items-center gap-2 px-5 py-3 rounded-full border border-white/20 bg-white/10 text-sm font-semibold text-cream-50 hover:bg-white/15 transition-colors duration-150"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                Llamar {{ $tenant->phone }}
                            </a>
                        @endif
                    </div>
                </div>

                <div class="md:col-span-5 rounded-2xl border border-champagne-500/30 bg-white/10 p-5 sm:p-6 space-y-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-champagne-400 font-bold">Horario y ubicación</p>
                    <p class="font-nails-editorial font-bold text-2xl text-white">{{ $tenant->name }}</p>

                    <dl class="space-y-3.5 text-sm">
                        @if ($tenant->address)
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-champagne-400 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                                </svg>
                                <div>
                                    <dt class="text-[11px] uppercase tracking-wider text-cream-200/65">Dirección</dt>
                                    <dd class="text-cream-100 mt-0.5">{{ $tenant->address }}</dd>
                                </div>
                            </div>
                        @endif

                        <div class="flex items-start gap-3">
                            <svg class="w-4 h-4 text-champagne-400 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <div>
                                <dt class="text-[11px] uppercase tracking-wider text-cream-200/65">Horario</dt>
                                <dd class="text-cream-100 mt-0.5">{{ $openingHours }}</dd>
                            </div>
                        </div>

                        @if ($tenant->phone)
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-champagne-400 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                <div>
                                    <dt class="text-[11px] uppercase tracking-wider text-cream-200/65">Teléfono</dt>
                                    <dd class="text-cream-100 mt-0.5">{{ $tenant->phone }}</dd>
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
function nailsSiteBooking(config) {
    return {
        services: config.services,
        specialists: config.specialists,
        dates: config.dates,
        slotsUrl: config.slotsUrl,
        showcaseCategory: 'all',
        bookingCategory: 'all',
        step: 1,
        selectedServiceId: config.initialServiceId,
        selectedSpecialistId: config.initialSpecialistId,
        selectedDate: config.initialDate,
        selectedTime: config.initialTime,
        notes: config.initialNotes || '',
        slots: [],
        loadingSlots: false,

        get selectedService() {
            return this.services.find(s => s.id === this.selectedServiceId) || null;
        },

        get selectedSpecialist() {
            return this.specialists.find(sp => sp.id === this.selectedSpecialistId) || null;
        },

        get canSubmit() {
            return Boolean(this.selectedServiceId && this.selectedSpecialistId && this.selectedDate && this.selectedTime);
        },

        init() {
            if (config.hasValidationErrors && this.canSubmit) {
                this.step = 4;
                this.fetchSlots();
            } else if (this.selectedServiceId && this.selectedSpecialistId && this.selectedDate) {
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
            this.step = this.selectedSpecialistId ? 3 : 2;
            if (this.step === 3) {
                this.fetchSlots();
            }
            document.getElementById('reservar')?.scrollIntoView({ behavior: 'smooth' });
        },

        pickSpecialistFromShowcase(id) {
            this.selectedSpecialistId = id;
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

        selectSpecialist(id) {
            this.selectedSpecialistId = id;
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

        hasPreference(pref) {
            return this.notes.split(' · ').map(p => p.trim()).includes(pref);
        },

        togglePreference(pref) {
            const parts = this.notes
                .split(' · ')
                .map(p => p.trim())
                .filter(Boolean);

            const idx = parts.indexOf(pref);
            if (idx >= 0) {
                parts.splice(idx, 1);
            } else {
                parts.push(pref);
            }
            this.notes = parts.join(' · ');
        },

        advanceMobile() {
            if (this.step === 1 && this.selectedServiceId) {
                this.goToStep(2);
            } else if (this.step === 2 && this.selectedSpecialistId) {
                this.goToStep(3);
            } else if (this.step === 3 && this.selectedTime) {
                this.goToStep(4);
            }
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
