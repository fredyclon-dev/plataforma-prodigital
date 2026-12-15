@extends('layouts.quotes', ['tenant' => $tenant, 'isLimpieza' => $isLimpieza])

@section('title', ($isLimpieza ? 'Calculadora de limpieza · ' : 'Presupuesto de reformas · ') . $tenant->name)
@section('description', $tenant->hero_subtitle ?: ($isLimpieza
    ? 'Calcula tu servicio de limpieza y solicita fecha online en ' . $tenant->name . '.'
    : 'Estima el presupuesto orientativo de tu reforma y solicita visita técnica en ' . $tenant->name . '.'))

@section('header')
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b {{ $isLimpieza ? 'border-aqua-100' : 'border-sand-200/80' }}">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="#inicio" class="flex items-center gap-3 min-w-0">
                @if ($tenant->logo_path)
                    <img
                        src="{{ asset('storage/' . $tenant->logo_path) }}"
                        alt="{{ $tenant->name }}"
                        class="w-10 h-10 rounded-xl object-cover border {{ $isLimpieza ? 'border-aqua-200' : 'border-sand-200' }} shrink-0"
                    >
                @else
                    <span
                        class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-sm"
                        style="background-color: var(--brand-color); color: var(--brand-ink);"
                        aria-hidden="true"
                    >
                        @if ($isLimpieza)
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3l2.2 6.2L20.5 11.5l-6.3 2.3L12 20l-2.2-6.2-6.3-2.3 6.3-2.3L12 3z"/>
                            </svg>
                        @else
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/>
                            </svg>
                        @endif
                    </span>
                @endif
                <div class="min-w-0">
                    <span class="font-display font-bold text-base sm:text-lg leading-none block truncate {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $tenant->name }}</span>
                    <span class="text-[11px] font-semibold tracking-wide block truncate mt-1 {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-600' }}">
                        {{ $tenant->address ?: ($isLimpieza ? 'Limpieza profesional · Presupuesto online' : 'Reformas e instalaciones · Visita técnica') }}
                    </span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-xs font-semibold uppercase tracking-[0.08em] {{ $isLimpieza ? 'text-petrol-700' : 'text-graphite-700' }}">
                <a href="#tarifas" class="transition-colors duration-150 {{ $isLimpieza ? 'hover:text-aqua-600' : 'hover:text-sand-600' }}">
                    {{ $isLimpieza ? 'Servicios' : 'Tarifas' }}
                </a>
                @if ($projects->isNotEmpty())
                    <a href="#proyectos" class="transition-colors duration-150 {{ $isLimpieza ? 'hover:text-aqua-600' : 'hover:text-sand-600' }}">
                        {{ $isLimpieza ? 'Servicios recientes' : 'Proyectos' }}
                    </a>
                @endif
                @if (! empty($galleryImages))
                    <a href="#galeria" class="transition-colors duration-150 {{ $isLimpieza ? 'hover:text-aqua-600' : 'hover:text-sand-600' }}">
                        Galería
                    </a>
                @endif
                <a href="#estimador" class="transition-colors duration-150 {{ $isLimpieza ? 'hover:text-aqua-600' : 'hover:text-sand-600' }}">
                    {{ $isLimpieza ? 'Calculadora' : 'Estimador' }}
                </a>
                <a href="#contacto" class="transition-colors duration-150 {{ $isLimpieza ? 'hover:text-aqua-600' : 'hover:text-sand-600' }}">
                    Contacto
                </a>
            </nav>

            <a
                href="#estimador"
                class="quotes-btn-primary inline-flex items-center gap-2 font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl shrink-0 shadow-sm"
            >
                {{ $isLimpieza ? 'Calcular precio' : 'Calcular presupuesto' }}
            </a>
        </div>
    </header>
@endsection

@section('content')
@php
    $packagesPayload = $packages->map(fn ($p) => [
        'id' => $p->id,
        'name' => $p->name,
        'unit_type' => $p->unit_type,
        'unit_label' => \App\Models\ServicePackage::UNIT_TYPES[$p->unit_type] ?? $p->unit_type,
        'base_price' => (float) $p->base_price,
        'description' => (string) ($p->description ?? ''),
    ])->values();

    $featuredPackage = $packages->first();

    $heroTitle = $tenant->hero_title ?: ($isLimpieza
        ? 'Limpieza profesional de viviendas y alojamientos con presupuesto al momento'
        : 'Reformas integrales, cocinas y suelos especiales con estimación orientativa');
    $heroSubtitle = $tenant->hero_subtitle ?: ($isLimpieza
        ? 'Selecciona el tipo de servicio y las horas o viviendas para conocer tu estimación al instante y solicitar fecha.'
        : 'Calcula una referencia orientativa por superficie o partida, revisa proyectos ejecutados y solicita visita técnica sin compromiso.');
    $openingHours = $tenant->opening_hours ?: ($isLimpieza
        ? 'Lun–Sáb · 08:30 – 19:30'
        : 'Lun–Vie · 08:30 – 18:30 · Visitas con cita previa');
@endphp

<div
    x-data="quoteEstimatorSite({
        packages: @js($packagesPayload),
        isLimpieza: @js($isLimpieza),
        initialPackageId: @js(old('package_id') ? (int) old('package_id') : ($packages->first()?->id)),
        initialQty: @js((float) old('estimated_area_or_hours', $isLimpieza ? 3 : 20)),
        hasValidationErrors: @js($errors->any()),
    })"
    x-init="init()"
    class="pb-20 sm:pb-0"
>
    {{-- 1. PORTADA / HERO --}}
    <section id="inicio" class="relative overflow-hidden border-b {{ $isLimpieza ? 'bg-gradient-to-br from-aqua-50 via-white to-mint-50/70 border-aqua-100 fresh-dots' : 'bg-sand-50 border-sand-200/80 arch-grid' }}">
        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 lg:py-20">
            <div class="grid lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                <div class="lg:col-span-7 min-w-0 text-left">
                    <div class="inline-flex items-center gap-2 rounded-full border bg-white px-3.5 py-1.5 text-xs font-semibold mb-5 shadow-sm {{ $isLimpieza ? 'border-aqua-200 text-aqua-700' : 'border-sand-200 text-graphite-700' }}">
                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: var(--brand-color);"></span>
                        <span>{{ $openingHours }}</span>
                    </div>

                    <h1 class="font-display text-3xl sm:text-5xl font-bold tracking-tight leading-[1.08] {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">
                        {{ $heroTitle }}
                    </h1>

                    <p class="mt-4 text-sm sm:text-base leading-relaxed max-w-xl {{ $isLimpieza ? 'text-petrol-700' : 'text-graphite-700' }}">
                        {{ $heroSubtitle }}
                    </p>

                    <div class="mt-7 flex flex-col sm:flex-row gap-3">
                        <a
                            href="#estimador"
                            class="quotes-btn-primary inline-flex items-center justify-center gap-2 font-bold text-sm sm:text-base px-6 py-3.5 rounded-xl shadow-sm"
                        >
                            {{ $isLimpieza ? 'Calcular mi limpieza ahora' : 'Calcular presupuesto y visita' }}
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/>
                            </svg>
                        </a>
                        <a
                            href="{{ $projects->isNotEmpty() && ! $isLimpieza ? '#proyectos' : '#tarifas' }}"
                            class="inline-flex items-center justify-center gap-2 border bg-white font-semibold text-sm sm:text-base px-6 py-3.5 rounded-xl transition-colors duration-150 {{ $isLimpieza ? 'border-aqua-200 text-petrol-900 hover:bg-aqua-50' : 'border-sand-300 text-graphite-900 hover:bg-sand-100' }}"
                        >
                            {{ $isLimpieza ? 'Ver servicios y tarifas' : ($projects->isNotEmpty() ? 'Ver proyectos realizados' : 'Ver tarifas de referencia') }}
                        </a>
                    </div>
                </div>

                {{-- Imagen principal o marcador neutral --}}
                <div class="lg:col-span-5 min-w-0">
                    @if ($tenant->hero_image_path)
                        <div class="relative rounded-3xl overflow-hidden border bg-white aspect-[4/3] shadow-lg {{ $isLimpieza ? 'border-aqua-200/80' : 'border-sand-200' }}">
                            <img
                                src="{{ asset('storage/' . $tenant->hero_image_path) }}"
                                alt="{{ $tenant->name }}"
                                class="w-full h-full object-cover"
                            >
                            @if ($featuredPackage)
                                <div class="absolute inset-x-4 bottom-4 bg-white/95 backdrop-blur rounded-2xl p-3.5 border flex items-center justify-between gap-3 {{ $isLimpieza ? 'border-aqua-100' : 'border-sand-200' }}">
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold uppercase tracking-wider {{ $isLimpieza ? 'text-mint-600' : 'text-sand-600' }}">Tarifa de referencia</p>
                                        <p class="font-semibold text-sm truncate {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $featuredPackage->name }}</p>
                                    </div>
                                    <span class="font-display text-lg font-bold shrink-0" style="color: var(--brand-color);">
                                        {{ number_format((float) $featuredPackage->base_price, 2, ',', '.') }} €
                                    </span>
                                </div>
                            @endif
                        </div>
                    @else
                        {{-- TODO: imagen pendiente (subir imagen principal de portada desde /app/{slug}/profile) --}}
                        <div class="rounded-3xl border aspect-[4/3] p-6 sm:p-8 flex flex-col justify-between relative overflow-hidden shadow-md {{ $isLimpieza ? 'border-aqua-200 bg-gradient-to-br from-white via-aqua-50 to-mint-50' : 'border-sand-200 bg-gradient-to-br from-graphite-900 via-graphite-900 to-graphite-800 text-white' }}">
                            <div class="relative flex items-center justify-between gap-3">
                                <span class="text-[11px] font-bold uppercase tracking-[0.14em] {{ $isLimpieza ? 'text-aqua-700' : 'text-sand-300' }}">
                                    {{ $isLimpieza ? 'Limpieza profesional · Presupuesto inmediato' : 'Obra y reformas · Visita técnica' }}
                                </span>
                                <span
                                    class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                                    style="background-color: var(--brand-color); color: var(--brand-ink);"
                                    aria-hidden="true"
                                >
                                    @if ($isLimpieza)
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 3l2.2 6.2L20.5 11.5l-6.3 2.3L12 20l-2.2-6.2-6.3-2.3 6.3-2.3L12 3z"/>
                                        </svg>
                                    @else
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/>
                                        </svg>
                                    @endif
                                </span>
                            </div>

                            <div class="relative space-y-4">
                                <div>
                                    <p class="font-display text-2xl sm:text-3xl font-bold {{ $isLimpieza ? 'text-petrol-900' : 'text-white' }}">{{ $tenant->name }}</p>
                                    <p class="mt-1 text-xs {{ $isLimpieza ? 'text-petrol-700' : 'text-sand-200/80' }}">
                                        {{ $tenant->address ?: 'Cobertura en Mallorca · Respuesta directa por WhatsApp' }}
                                    </p>
                                </div>

                                @if ($featuredPackage)
                                    <div class="rounded-2xl p-3.5 border flex items-center justify-between gap-3 {{ $isLimpieza ? 'bg-white/95 border-aqua-200' : 'bg-white/10 border-white/15' }}">
                                        <div class="min-w-0">
                                            <p class="text-[10px] font-bold uppercase tracking-wider {{ $isLimpieza ? 'text-mint-600' : 'text-sand-300' }}">Tarifa base</p>
                                            <p class="font-semibold text-sm truncate {{ $isLimpieza ? 'text-petrol-900' : 'text-white' }}">{{ $featuredPackage->name }}</p>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <span class="font-display text-lg font-bold block {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-300' }}">
                                                {{ number_format((float) $featuredPackage->base_price, 2, ',', '.') }} €
                                            </span>
                                            <span class="text-[10px] {{ $isLimpieza ? 'text-petrol-500' : 'text-sand-200/70' }}">
                                                {{ \App\Models\ServicePackage::UNIT_TYPES[$featuredPackage->unit_type] ?? $featuredPackage->unit_type }}
                                            </span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Franja de confianza --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-10 pt-8 border-t {{ $isLimpieza ? 'border-aqua-100' : 'border-sand-200' }}">
                <div class="bg-white border rounded-2xl p-3.5 {{ $isLimpieza ? 'border-aqua-100' : 'border-sand-200' }}">
                    <p class="font-display text-xl sm:text-2xl font-bold {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $packages->count() }}</p>
                    <p class="text-xs mt-0.5 {{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">
                        {{ $isLimpieza ? 'Servicios con tarifa' : 'Partidas y tarifas' }}
                    </p>
                </div>
                <div class="bg-white border rounded-2xl p-3.5 {{ $isLimpieza ? 'border-aqua-100' : 'border-sand-200' }}">
                    <p class="font-display text-xl sm:text-2xl font-bold {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-600' }}">{{ $projects->count() }}</p>
                    <p class="text-xs mt-0.5 {{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">
                        {{ $isLimpieza ? 'Servicios recientes' : 'Proyectos publicados' }}
                    </p>
                </div>
                <div class="bg-white border rounded-2xl p-3.5 {{ $isLimpieza ? 'border-aqua-100' : 'border-sand-200' }}">
                    <p class="font-display text-xl sm:text-2xl font-bold {{ $isLimpieza ? 'text-mint-600' : 'text-graphite-900' }}">&lt; 24 h</p>
                    <p class="text-xs mt-0.5 {{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Respuesta directa</p>
                </div>
                <div class="bg-white border rounded-2xl p-3.5 {{ $isLimpieza ? 'border-aqua-100' : 'border-sand-200' }}">
                    <p class="font-display text-xl sm:text-2xl font-bold {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">
                        {{ $isLimpieza ? 'Sin prepago' : 'Visita técnica' }}
                    </p>
                    <p class="text-xs mt-0.5 {{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">
                        {{ $isLimpieza ? 'Confirmación por WhatsApp' : 'Presupuesto sin compromiso' }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. TARIFAS Y SERVICIOS --}}
    <section id="tarifas" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 border-b {{ $isLimpieza ? 'border-aqua-100' : 'border-sand-200/80' }}">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-600' }}">
                    {{ $isLimpieza ? 'Servicios y tarifas transparentes' : 'Tarifas orientativas por partida' }}
                </p>
                <h2 class="font-display text-2xl sm:text-4xl font-bold mt-1 {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">
                    {{ $isLimpieza ? 'Elige el servicio que necesitas' : 'Trabajos y referencias por m² o proyecto' }}
                </h2>
            </div>
            <p class="text-xs {{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Pulsa cualquier paquete para preseleccionarlo en la calculadora.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @forelse ($packages as $pkg)
                <article class="rounded-2xl border bg-white p-5 flex flex-col justify-between gap-4 transition-all duration-150 {{ $isLimpieza ? 'border-aqua-200/80 hover:border-aqua-500 hover:shadow-sm' : 'border-sand-200 hover:border-sand-500 hover:shadow-sm' }}">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full {{ $isLimpieza ? 'bg-aqua-50 text-aqua-700 border border-aqua-200' : 'bg-sand-100 text-sand-700 border border-sand-200' }}">
                                {{ \App\Models\ServicePackage::UNIT_TYPES[$pkg->unit_type] ?? $pkg->unit_type }}
                            </span>
                            <span class="font-display text-xl font-bold shrink-0 {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">
                                {{ number_format((float) $pkg->base_price, 2, ',', '.') }} €
                            </span>
                        </div>
                        <h3 class="text-base font-bold leading-snug {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $pkg->name }}</h3>
                        @if ($pkg->description)
                            <p class="mt-2 text-xs leading-relaxed {{ $isLimpieza ? 'text-petrol-700' : 'text-graphite-500' }}">{{ $pkg->description }}</p>
                        @endif
                    </div>

                    <div class="pt-3 border-t flex items-center justify-between {{ $isLimpieza ? 'border-aqua-100' : 'border-sand-100' }}">
                        <span class="text-[11px] {{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Precio de referencia</span>
                        <button
                            type="button"
                            @click="pickPackageFromShowcase({{ $pkg->id }})"
                            class="text-xs font-bold inline-flex items-center gap-1 hover:opacity-80 transition-opacity duration-150"
                            style="color: var(--brand-color);"
                        >
                            Estimar ahora
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </button>
                    </div>
                </article>
            @empty
                <p class="text-sm md:col-span-3 {{ $isLimpieza ? 'text-petrol-700' : 'text-graphite-500' }}">
                    Puedes indicar el servicio que necesitas directamente en el formulario inferior.
                </p>
            @endforelse
        </div>
    </section>

    {{-- 3. PROYECTOS REALIZADOS (REFORMAS) / SERVICIOS RECIENTES (LIMPIEZA) --}}
    @if ($projects->isNotEmpty())
        <section id="proyectos" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 border-b {{ $isLimpieza ? 'border-aqua-100' : 'border-sand-200/80' }}">
            <div class="mb-8">
                <p class="text-xs font-bold uppercase tracking-[0.16em] {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-600' }}">
                    {{ $isLimpieza ? 'Trabajos en la isla' : 'Obra ejecutada' }}
                </p>
                <h2 class="font-display text-2xl sm:text-4xl font-bold mt-1 {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">
                    {{ $isLimpieza ? 'Servicios recientes' : 'Proyectos realizados' }}
                </h2>
                <p class="mt-2 text-sm {{ $isLimpieza ? 'text-petrol-700' : 'text-graphite-500' }}">
                    {{ $isLimpieza ? 'Ejemplos de intervenciones recientes en viviendas, fin de obra y alojamientos.' : 'Selección de obras finalizadas con plazos y calidades reales.' }}
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach ($projects as $project)
                    <article class="rounded-3xl border overflow-hidden bg-white shadow-sm flex flex-col {{ $isLimpieza ? 'border-aqua-200/80' : 'border-sand-200' }}">
                        @if ($project->photo_path)
                            <div class="aspect-[16/9] bg-sand-50 overflow-hidden">
                                <img
                                    src="{{ asset('storage/' . $project->photo_path) }}"
                                    alt="{{ $project->title }}"
                                    loading="lazy"
                                    class="w-full h-full object-cover"
                                >
                            </div>
                        @else
                            {{-- TODO: imagen pendiente (opcional: subir foto del proyecto desde /app/{slug}/portfolio-projects) --}}
                            <div class="px-5 py-4 border-b flex items-center justify-between gap-3 {{ $isLimpieza ? 'bg-aqua-50/70 border-aqua-100' : 'bg-sand-50 border-sand-200/80' }}">
                                <span class="text-xs font-semibold {{ $isLimpieza ? 'text-aqua-700' : 'text-sand-700' }}">
                                    {{ $project->location ?: 'Mallorca' }}
                                </span>
                                @if ($project->completion_days)
                                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-white border {{ $isLimpieza ? 'border-aqua-200 text-petrol-900' : 'border-sand-200 text-graphite-900' }}">
                                        {{ $project->completion_days }} {{ $project->completion_days === 1 ? 'día' : 'días' }}
                                    </span>
                                @endif
                            </div>
                        @endif

                        <div class="p-5 sm:p-6 flex-1 flex flex-col justify-between gap-3">
                            <div>
                                @if ($project->photo_path)
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                        @if ($project->location)
                                            <span class="text-xs font-semibold {{ $isLimpieza ? 'text-aqua-700' : 'text-sand-600' }}">{{ $project->location }}</span>
                                        @endif
                                        @if ($project->completion_days)
                                            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $isLimpieza ? 'bg-aqua-50 text-petrol-900 border border-aqua-200' : 'bg-sand-100 text-graphite-900 border border-sand-200' }}">
                                                {{ $project->completion_days }} {{ $project->completion_days === 1 ? 'día' : 'días' }}
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                <h3 class="font-display text-lg font-bold leading-snug {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $project->title }}</h3>
                                @if ($project->summary)
                                    <p class="mt-2 text-sm leading-relaxed {{ $isLimpieza ? 'text-petrol-700' : 'text-graphite-500' }}">{{ $project->summary }}</p>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 4. GALERÍA OPCIONAL DEL NEGOCIO (solo visible si se han subido fotos en /app/{slug}/profile) --}}
    @if (! empty($galleryImages))
        <section id="galeria" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 border-b {{ $isLimpieza ? 'border-aqua-100' : 'border-sand-200/80' }}">
            <div class="mb-8">
                <p class="text-xs font-bold uppercase tracking-[0.16em] {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-600' }}">Imágenes propias</p>
                <h2 class="font-display text-2xl sm:text-4xl font-bold mt-1 {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">Galería de trabajos</h2>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4">
                @foreach ($galleryImages as $idx => $imagePath)
                    <figure class="rounded-2xl overflow-hidden border aspect-square {{ $isLimpieza ? 'border-aqua-200/80 bg-aqua-50' : 'border-sand-200 bg-sand-50' }}">
                        <img
                            src="{{ asset('storage/' . $imagePath) }}"
                            alt="Trabajo realizado por {{ $tenant->name }} ({{ $idx + 1 }})"
                            loading="lazy"
                            class="w-full h-full object-cover"
                        >
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 5. ESTIMADOR ORIENTATIVO Y FORMULARIO DE SOLICITUD --}}
    <section id="estimador" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <div class="rounded-3xl p-6 sm:p-10 shadow-xl border overflow-hidden {{ $isLimpieza ? 'bg-white border-aqua-200/90 text-petrol-900' : 'bg-graphite-900 border-graphite-800 text-white' }}">
            <div class="max-w-2xl mb-8">
                <p class="text-xs font-bold uppercase tracking-[0.18em] {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-300' }}">
                    {{ $isLimpieza ? 'Calculadora de precio orientativo' : 'Estimador orientativo y visita técnica' }}
                </p>
                <h2 class="font-display text-2xl sm:text-4xl font-bold mt-1 {{ $isLimpieza ? 'text-petrol-900' : 'text-white' }}">
                    {{ $isLimpieza ? 'Calcula tu limpieza y solicita fecha' : 'Calcula tu presupuesto y solicita visita' }}
                </h2>
                <p class="text-sm mt-2 {{ $isLimpieza ? 'text-petrol-700' : 'text-slate-300' }}">
                    {{ $isLimpieza
                        ? 'Selecciona el servicio y las horas o viviendas para obtener una referencia al momento. Confirmamos disponibilidad por WhatsApp.'
                        : 'Ajusta el tipo de trabajo y la superficie aproximada para ver una estimación inmediata y agendar visita técnica sin compromiso.' }}
                </p>
            </div>

            @if ($errors->any())
                <div class="mb-6 rounded-2xl border px-4 py-3 text-sm {{ $isLimpieza ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-rose-500/40 bg-rose-500/15 text-rose-200' }}">
                    <p class="font-semibold mb-1">Revisa los datos de tu solicitud</p>
                    <ul class="list-disc pl-5 space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ $storeRoute }}">
                @csrf
                <input type="hidden" name="package_id" :value="selectedPackageId ?? ''">
                <input type="hidden" name="service_type" :value="selectedPackage ? selectedPackage.name : '{{ old('service_type', $isLimpieza ? 'Limpieza general' : 'Reforma integral') }}'">

                <div class="grid lg:grid-cols-12 gap-7 items-start">
                    {{-- Columna izquierda: selector + cantidad + formulario detallado --}}
                    <div class="lg:col-span-8 min-w-0 space-y-6">
                        {{-- Paso 1: Paquete / Tipo de servicio --}}
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider mb-3 {{ $isLimpieza ? 'text-aqua-700' : 'text-sand-300' }}">
                                1. {{ $isLimpieza ? 'Tipo de servicio' : 'Tipo de trabajo' }}
                            </p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($packages as $pkg)
                                    <button
                                        type="button"
                                        @click="selectPackage({{ $pkg->id }})"
                                        class="w-full text-left p-4 rounded-2xl border transition-colors duration-150"
                                        :style="selectedPackageId === {{ $pkg->id }} ? 'border-color: var(--brand-color);' : ''"
                                        :class="selectedPackageId === {{ $pkg->id }}
                                            ? '{{ $isLimpieza ? 'bg-aqua-50 text-petrol-900 shadow-sm' : 'bg-graphite-800 text-white shadow-sm' }}'
                                            : '{{ $isLimpieza ? 'border-aqua-200/80 bg-white hover:border-aqua-500 text-petrol-900' : 'border-white/10 bg-graphite-800/50 hover:border-sand-500 text-slate-200' }}'"
                                    >
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-sm font-bold">{{ $pkg->name }}</span>
                                            <span class="font-display text-base font-bold shrink-0 {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-300' }}">
                                                {{ number_format((float) $pkg->base_price, 2, ',', '.') }} €
                                            </span>
                                        </div>
                                        <p class="text-[11px] mt-1 {{ $isLimpieza ? 'text-petrol-500' : 'text-slate-400' }}">
                                            {{ \App\Models\ServicePackage::UNIT_TYPES[$pkg->unit_type] ?? $pkg->unit_type }}
                                        </p>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Paso 2: Cantidad (m² / horas / viviendas) --}}
                        <div class="rounded-2xl border p-4 sm:p-5 space-y-4 {{ $isLimpieza ? 'bg-aqua-50/50 border-aqua-200/80' : 'bg-graphite-800/70 border-white/10' }}">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <label for="estimated_area_or_hours" class="text-xs font-bold uppercase tracking-wider {{ $isLimpieza ? 'text-aqua-700' : 'text-sand-300' }}" x-text="'2. ' + quantityLabel"></label>
                                <div class="inline-flex items-center gap-2 rounded-xl border px-3 py-1.5 {{ $isLimpieza ? 'bg-white border-aqua-200' : 'bg-graphite-900 border-white/15' }}">
                                    <input
                                        id="estimated_area_or_hours"
                                        name="estimated_area_or_hours"
                                        type="number"
                                        min="1"
                                        max="5000"
                                        step="1"
                                        required
                                        x-model.number="quantity"
                                        class="w-16 bg-transparent text-right font-display font-bold text-base focus:outline-none {{ $isLimpieza ? 'text-petrol-900' : 'text-sand-300' }}"
                                    >
                                    <span class="text-xs font-semibold {{ $isLimpieza ? 'text-petrol-500' : 'text-slate-400' }}" x-text="quantityUnitShort"></span>
                                </div>
                            </div>

                            {{-- Control rápido según unidad --}}
                            <template x-if="selectedPackage && selectedPackage.unit_type === 'm2'">
                                <div>
                                    <input
                                        type="range"
                                        min="4"
                                        max="250"
                                        step="1"
                                        x-model.number="quantity"
                                        aria-label="Superficie aproximada en metros cuadrados"
                                        class="w-full cursor-pointer accent-sand-500"
                                    >
                                    <div class="flex justify-between text-[11px] mt-1 {{ $isLimpieza ? 'text-petrol-500' : 'text-slate-400' }}">
                                        <span>4 m²</span>
                                        <span>50 m²</span>
                                        <span>120 m²</span>
                                        <span>250 m²</span>
                                    </div>
                                </div>
                            </template>

                            <template x-if="selectedPackage && selectedPackage.unit_type === 'hora'">
                                <div class="flex flex-wrap gap-2">
                                    @foreach ([2, 3, 4, 5, 6, 8] as $h)
                                        <button
                                            type="button"
                                            @click="quantity = {{ $h }}"
                                            class="px-3.5 py-1.5 rounded-xl border text-xs font-bold transition-colors duration-150"
                                            :style="Number(quantity) === {{ $h }} ? 'background-color: var(--brand-color); border-color: var(--brand-color); color: var(--brand-ink);' : ''"
                                            :class="Number(quantity) === {{ $h }}
                                                ? ''
                                                : '{{ $isLimpieza ? 'border-aqua-200 bg-white text-petrol-900 hover:border-aqua-500' : 'border-white/15 bg-graphite-900 text-slate-200 hover:border-sand-500' }}'"
                                        >
                                            {{ $h }} h
                                        </button>
                                    @endforeach
                                </div>
                            </template>

                            <template x-if="selectedPackage && !isMultiplier">
                                <p class="text-xs {{ $isLimpieza ? 'text-petrol-700' : 'text-slate-300' }}">
                                    Esta tarifa es un importe fijo de referencia por {{ $isLimpieza ? 'vivienda' : 'proyecto' }}. Indica la cantidad de unidades para nuestro equipo técnico.
                                </p>
                            </template>
                        </div>

                        {{-- Paso 3: Zona, Fecha y Datos de Contacto --}}
                        <div class="space-y-4">
                            <p class="text-xs font-bold uppercase tracking-wider {{ $isLimpieza ? 'text-aqua-700' : 'text-sand-300' }}">
                                3. {{ $isLimpieza ? 'Zona, fecha deseada y contacto' : 'Ubicación, visita técnica y contacto' }}
                            </p>

                            <div class="grid sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="location_zone" class="block text-xs font-bold mb-1.5 {{ $isLimpieza ? 'text-petrol-700' : 'text-slate-200' }}">Municipio / Zona (Mallorca) *</label>
                                    <input
                                        id="location_zone"
                                        name="location_zone"
                                        type="text"
                                        required
                                        value="{{ old('location_zone') }}"
                                        placeholder="Ej. Palma, Calvià, Sóller"
                                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm focus:outline-none {{ $isLimpieza ? 'border-aqua-200 bg-aqua-50/30 text-petrol-900 focus:border-aqua-500' : 'border-white/15 bg-graphite-800 text-white placeholder-slate-400 focus:border-sand-500' }}"
                                    >
                                </div>
                                <div>
                                    <label for="preferred_date" class="block text-xs font-bold mb-1.5 {{ $isLimpieza ? 'text-petrol-700' : 'text-slate-200' }}">
                                        {{ $isLimpieza ? 'Fecha deseada del servicio (opcional)' : 'Fecha preferente visita técnica (opcional)' }}
                                    </label>
                                    <input
                                        id="preferred_date"
                                        name="preferred_date"
                                        type="date"
                                        value="{{ old('preferred_date') }}"
                                        min="{{ now()->format('Y-m-d') }}"
                                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm focus:outline-none {{ $isLimpieza ? 'border-aqua-200 bg-aqua-50/30 text-petrol-900 focus:border-aqua-500' : 'border-white/15 bg-graphite-800 text-white focus:border-sand-500' }}"
                                        @if (! $isLimpieza) style="color-scheme: dark;" @endif
                                    >
                                </div>
                                <div>
                                    <label for="customer_name" class="block text-xs font-bold mb-1.5 {{ $isLimpieza ? 'text-petrol-700' : 'text-slate-200' }}">Nombre y apellidos *</label>
                                    <input
                                        id="customer_name"
                                        name="customer_name"
                                        type="text"
                                        required
                                        value="{{ old('customer_name') }}"
                                        placeholder="{{ $isLimpieza ? 'Ej. Elena Obrador' : 'Ej. Miquel Serra' }}"
                                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm focus:outline-none {{ $isLimpieza ? 'border-aqua-200 bg-aqua-50/30 text-petrol-900 focus:border-aqua-500' : 'border-white/15 bg-graphite-800 text-white placeholder-slate-400 focus:border-sand-500' }}"
                                    >
                                </div>
                                <div>
                                    <label for="customer_phone" class="block text-xs font-bold mb-1.5 {{ $isLimpieza ? 'text-petrol-700' : 'text-slate-200' }}">Teléfono / WhatsApp *</label>
                                    <input
                                        id="customer_phone"
                                        name="customer_phone"
                                        type="tel"
                                        required
                                        value="{{ old('customer_phone') }}"
                                        placeholder="Ej. 600 555 210"
                                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm focus:outline-none {{ $isLimpieza ? 'border-aqua-200 bg-aqua-50/30 text-petrol-900 focus:border-aqua-500' : 'border-white/15 bg-graphite-800 text-white placeholder-slate-400 focus:border-sand-500' }}"
                                    >
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="customer_email" class="block text-xs font-bold mb-1.5 {{ $isLimpieza ? 'text-petrol-700' : 'text-slate-200' }}">Correo electrónico (opcional)</label>
                                    <input
                                        id="customer_email"
                                        name="customer_email"
                                        type="email"
                                        value="{{ old('customer_email') }}"
                                        placeholder="nombre@correo.com"
                                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm focus:outline-none {{ $isLimpieza ? 'border-aqua-200 bg-aqua-50/30 text-petrol-900 focus:border-aqua-500' : 'border-white/15 bg-graphite-800 text-white placeholder-slate-400 focus:border-sand-500' }}"
                                    >
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="details" class="block text-xs font-bold mb-1.5 {{ $isLimpieza ? 'text-petrol-700' : 'text-slate-200' }}">
                                        {{ $isLimpieza ? 'Detalles del espacio o necesidades (opcional)' : 'Detalles del proyecto y disponibilidad para visita (opcional)' }}
                                    </label>
                                    <textarea
                                        id="details"
                                        name="details"
                                        rows="3"
                                        placeholder="{{ $isLimpieza ? 'Número de habitaciones, baños, horario de check-out o mascotas' : 'Estado actual, materiales deseados y franja horaria para la visita técnica' }}"
                                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm focus:outline-none {{ $isLimpieza ? 'border-aqua-200 bg-aqua-50/30 text-petrol-900 focus:border-aqua-500' : 'border-white/15 bg-graphite-800 text-white placeholder-slate-400 focus:border-sand-500' }}"
                                    >{{ old('details') }}</textarea>
                                </div>
                            </div>

                            <button
                                type="submit"
                                class="quotes-btn-primary w-full py-3.5 rounded-xl text-sm sm:text-base font-bold shadow-sm"
                            >
                                {{ $isLimpieza ? 'Solicitar presupuesto y fecha' : 'Solicitar presupuesto y visita técnica' }}
                            </button>
                        </div>
                    </div>

                    {{-- Columna derecha: Resumen orientativo en vivo --}}
                    <aside class="lg:col-span-4 min-w-0 rounded-2xl p-5 sm:p-6 lg:sticky lg:top-20 {{ $isLimpieza ? 'bg-gradient-to-b from-petrol-900 to-petrol-950 text-white shadow-xl' : 'bg-white text-graphite-900 shadow-xl' }}">
                        <div class="flex items-center justify-between pb-3 mb-4 border-b {{ $isLimpieza ? 'border-white/10' : 'border-sand-200' }}">
                            <h3 class="font-display text-lg font-bold">Tu estimación en vivo</h3>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full {{ $isLimpieza ? 'bg-mint-500/20 text-mint-300 border border-mint-400/30' : 'bg-sand-100 text-sand-700 border border-sand-200' }}">
                                Orientativo
                            </span>
                        </div>

                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between gap-2">
                                <dt class="{{ $isLimpieza ? 'text-sky-100/70' : 'text-graphite-500' }}">Servicio</dt>
                                <dd class="font-semibold text-right" x-text="selectedPackage ? selectedPackage.name : 'Personalizado'"></dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="{{ $isLimpieza ? 'text-sky-100/70' : 'text-graphite-500' }}">Tarifa base</dt>
                                <dd class="font-semibold text-right" x-text="selectedPackage ? (formatMoney(selectedPackage.base_price) + ' € (' + selectedPackage.unit_label + ')') : '—'"></dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="{{ $isLimpieza ? 'text-sky-100/70' : 'text-graphite-500' }}">Cantidad</dt>
                                <dd class="font-semibold text-right" x-text="(Math.max(1, Number(quantity) || 1)) + ' ' + quantityUnitShort"></dd>
                            </div>
                        </dl>

                        <div class="mt-5 pt-4 border-t flex items-baseline justify-between {{ $isLimpieza ? 'border-white/15' : 'border-sand-200' }}">
                            <span class="text-xs uppercase tracking-wider font-bold {{ $isLimpieza ? 'text-sky-100/75' : 'text-graphite-500' }}">Estimación</span>
                            <span class="font-display text-3xl font-bold {{ $isLimpieza ? 'text-mint-400' : 'text-graphite-900' }}" x-text="estimatedTotalFormatted + ' €'"></span>
                        </div>

                        <p class="text-[11px] mt-4 leading-relaxed {{ $isLimpieza ? 'text-sky-100/65' : 'text-graphite-500' }}">
                            {{ $isLimpieza
                                ? 'Importe orientativo calculado sobre nuestras tarifas vigentes. Sin pago por adelantado.'
                                : 'Importe orientativo de referencia sujeto a medición y confirmación tras visita técnica.' }}
                        </p>
                    </aside>
                </div>
            </form>
        </div>
    </section>

    {{-- 6. CONTACTO Y UBICACIÓN --}}
    <section id="contacto" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 pb-12 sm:pb-16">
        <div class="rounded-3xl border p-6 sm:p-10 shadow-sm {{ $isLimpieza ? 'border-aqua-200/80 bg-aqua-50/40' : 'border-sand-200 bg-sand-50/70' }}">
            <div class="grid md:grid-cols-12 gap-8 items-center">
                <div class="md:col-span-7 min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-600' }}">Contacto directo</p>
                    <h2 class="font-display text-2xl sm:text-4xl font-bold mt-1 {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">
                        {{ $isLimpieza ? 'Resolvemos tus dudas por WhatsApp' : 'Habla con nuestro equipo técnico' }}
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed max-w-xl {{ $isLimpieza ? 'text-petrol-700' : 'text-graphite-700' }}">
                        {{ $isLimpieza
                            ? '¿Tienes una vivienda turística con cambios semanales o una limpieza de fin de obra urgente? Escríbenos directamente.'
                            : 'Si prefieres enviarnos planos, medidas o fotos de tu vivienda antes de la visita técnica, escríbenos por WhatsApp.' }}
                    </p>

                    <div class="mt-6 flex flex-wrap gap-3">
                        @if ($whatsappUrl)
                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="quotes-btn-primary inline-flex items-center gap-2 px-5 py-3 rounded-xl text-sm font-bold shadow-sm"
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
                                class="inline-flex items-center gap-2 px-5 py-3 rounded-xl border bg-white text-sm font-semibold transition-colors duration-150 {{ $isLimpieza ? 'border-aqua-200 text-petrol-900 hover:border-aqua-600' : 'border-sand-300 text-graphite-900 hover:border-graphite-900' }}"
                            >
                                <svg class="w-4 h-4 {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                Llamar {{ $tenant->phone }}
                            </a>
                        @endif
                    </div>
                </div>

                <div class="md:col-span-5 min-w-0 rounded-2xl border bg-white p-5 sm:p-6 space-y-4 {{ $isLimpieza ? 'border-aqua-200/80' : 'border-sand-200' }}">
                    <p class="text-xs uppercase tracking-[0.14em] font-bold {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-600' }}">Horario y ubicación</p>
                    <p class="font-display font-bold text-xl {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $tenant->name }}</p>

                    <dl class="space-y-3.5 text-sm">
                        @if ($tenant->address)
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 mt-0.5 shrink-0 {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                                </svg>
                                <div>
                                    <dt class="text-[11px] uppercase tracking-wider {{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Dirección</dt>
                                    <dd class="mt-0.5 {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $tenant->address }}</dd>
                                </div>
                            </div>
                        @endif

                        <div class="flex items-start gap-3">
                            <svg class="w-4 h-4 mt-0.5 shrink-0 {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <div>
                                <dt class="text-[11px] uppercase tracking-wider {{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Horario</dt>
                                <dd class="mt-0.5 {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $openingHours }}</dd>
                            </div>
                        </div>

                        @if ($tenant->phone)
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 mt-0.5 shrink-0 {{ $isLimpieza ? 'text-aqua-600' : 'text-sand-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                <div>
                                    <dt class="text-[11px] uppercase tracking-wider {{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}">Teléfono</dt>
                                    <dd class="mt-0.5 {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}">{{ $tenant->phone }}</dd>
                                </div>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
    </section>

    {{-- Barra fija móvil con estimación en vivo --}}
    <div class="sm:hidden fixed inset-x-0 bottom-0 z-30 bg-white/95 backdrop-blur border-t px-4 py-2.5 {{ $isLimpieza ? 'border-aqua-200' : 'border-sand-200' }}">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold truncate {{ $isLimpieza ? 'text-petrol-500' : 'text-graphite-500' }}" x-text="selectedPackage ? selectedPackage.name : 'Presupuesto orientativo'"></p>
                <p class="font-display text-base font-bold leading-tight {{ $isLimpieza ? 'text-petrol-900' : 'text-graphite-900' }}" x-text="estimatedTotalFormatted + ' € orientativo'"></p>
            </div>
            <a href="#estimador" class="quotes-btn-primary px-4 py-2.5 rounded-xl text-xs font-bold shrink-0">
                {{ $isLimpieza ? 'Solicitar fecha' : 'Pedir presupuesto' }}
            </a>
        </div>
    </div>
</div>

<script>
function quoteEstimatorSite(config) {
    return {
        packages: config.packages,
        isLimpieza: config.isLimpieza,
        selectedPackageId: config.initialPackageId,
        quantity: config.initialQty || 1,

        init() {
            if (config.hasValidationErrors) {
                setTimeout(() => {
                    document.getElementById('estimador')?.scrollIntoView({ behavior: 'smooth' });
                }, 50);
            }
        },

        get selectedPackage() {
            return this.packages.find(p => p.id === this.selectedPackageId) || null;
        },

        get isMultiplier() {
            return Boolean(this.selectedPackage && ['m2', 'hora'].includes(this.selectedPackage.unit_type));
        },

        selectPackage(id) {
            this.selectedPackageId = id;
            const pkg = this.selectedPackage;
            if (pkg) {
                if (pkg.unit_type === 'm2' && (Number(this.quantity) < 4 || Number(this.quantity) > 250)) {
                    this.quantity = 20;
                } else if (pkg.unit_type === 'hora' && Number(this.quantity) < 2) {
                    this.quantity = 3;
                } else if (['vivienda', 'proyecto'].includes(pkg.unit_type) && Number(this.quantity) > 10) {
                    this.quantity = 1;
                }
            }
        },

        pickPackageFromShowcase(id) {
            this.selectPackage(id);
            document.getElementById('estimador')?.scrollIntoView({ behavior: 'smooth' });
        },

        get quantityLabel() {
            if (!this.selectedPackage) return 'Superficie (m²) o horas';
            if (this.selectedPackage.unit_type === 'm2') return 'Superficie estimada (m²)';
            if (this.selectedPackage.unit_type === 'hora') return 'Horas estimadas';
            if (this.selectedPackage.unit_type === 'vivienda') return 'Número de viviendas';
            return 'Unidades / proyectos';
        },

        get quantityUnitShort() {
            if (!this.selectedPackage) return 'uds';
            if (this.selectedPackage.unit_type === 'm2') return 'm²';
            if (this.selectedPackage.unit_type === 'hora') return 'horas';
            if (this.selectedPackage.unit_type === 'vivienda') return Number(this.quantity) === 1 ? 'vivienda' : 'viviendas';
            return Number(this.quantity) === 1 ? 'proyecto' : 'proyectos';
        },

        formatMoney(val) {
            return Number(val || 0).toFixed(2).replace('.', ',');
        },

        get estimatedTotalFormatted() {
            if (!this.selectedPackage) return '0,00';
            const q = Math.max(1, Number(this.quantity) || 1);
            const total = this.isMultiplier
                ? (this.selectedPackage.base_price * q)
                : this.selectedPackage.base_price;
            return this.formatMoney(total);
        },
    };
}
</script>
@endsection
