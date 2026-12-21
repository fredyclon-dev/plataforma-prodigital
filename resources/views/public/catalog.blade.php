@extends('layouts.catalog', ['tenant' => $tenant, 'isB2B' => $isB2B])

@section('title', ($isB2B ? 'Catálogo mayorista y reparto 24h · ' : 'Catálogo y pedidos · ') . $tenant->name)
@section('description', $tenant->hero_subtitle ?: ($isB2B
    ? 'Consulta stock real, ofertas de la semana y tramita tu pedido 24h sin registro en ' . $tenant->name . '.'
    : 'Explora el catálogo y haz tu pedido por WhatsApp sin registro en ' . $tenant->name . '.'))

@section('header')
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b {{ $isB2B ? 'border-slate-200' : 'border-amber-200/70' }}">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="#inicio" class="flex items-center gap-3 min-w-0">
                @if ($tenant->logo_path)
                    <img
                        src="{{ asset('storage/' . $tenant->logo_path) }}"
                        alt="{{ $tenant->name }}"
                        class="w-10 h-10 rounded-xl object-cover border {{ $isB2B ? 'border-slate-200' : 'border-amber-200' }} shrink-0"
                    >
                @else
                    @php
                        $brandMonogram = strtoupper(collect(explode(' ', trim($tenant->name)))->filter()->take(2)->map(fn ($p) => substr($p, 0, 1))->implode(''));
                    @endphp
                    <span
                        class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-display font-bold text-sm shadow-sm"
                        style="background-color: var(--brand-color); color: var(--brand-ink);"
                        aria-hidden="true"
                    >
                        {{ $brandMonogram ?: ($isB2B ? 'D' : 'L') }}
                    </span>
                @endif
                <div class="min-w-0">
                    <span class="font-display font-bold text-base sm:text-lg leading-none block truncate {{ $isB2B ? 'text-corp-900' : 'text-cocoa-900' }}">{{ $tenant->name }}</span>
                    <span class="text-[11px] font-semibold tracking-wide block truncate mt-1 {{ $isB2B ? 'text-action-600' : 'text-terracotta-600' }}">
                        {{ $tenant->address ?: ($isB2B ? 'Reparto 24h · Pedido sin registro' : 'Catálogo directo · Pedido por WhatsApp') }}
                    </span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-xs font-semibold uppercase tracking-[0.08em] {{ $isB2B ? 'text-slate-600' : 'text-cocoa-700' }}">
                @if ($weeklyOffers->isNotEmpty())
                    <a href="#ofertas" class="transition-colors duration-150 {{ $isB2B ? 'hover:text-action-600' : 'hover:text-terracotta-600' }}">Ofertas</a>
                @endif
                <a href="#catalogo" class="transition-colors duration-150 {{ $isB2B ? 'hover:text-corp-800' : 'hover:text-terracotta-600' }}">Catálogo</a>
                @if (! empty($galleryImages))
                    <a href="#galeria" class="transition-colors duration-150 {{ $isB2B ? 'hover:text-corp-800' : 'hover:text-terracotta-600' }}">Galería</a>
                @endif
                <a href="#checkout-pedido" class="transition-colors duration-150 {{ $isB2B ? 'hover:text-corp-800' : 'hover:text-terracotta-600' }}">Mi pedido</a>
                <a href="#contacto" class="transition-colors duration-150 {{ $isB2B ? 'hover:text-corp-800' : 'hover:text-terracotta-600' }}">Contacto</a>
            </nav>

            <a
                href="#checkout-pedido"
                class="catalog-btn-primary inline-flex items-center gap-2 font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl shrink-0 shadow-sm"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>
                <span>{{ $isB2B ? 'Pedido rápido' : 'Mi pedido' }}</span>
            </a>
        </div>
    </header>
@endsection

@section('content')
@php
    $productsPayload = $products->map(fn ($p) => [
        'id' => $p->id,
        'category_id' => $p->category_id,
        'name' => $p->name,
        'sku' => (string) ($p->sku ?? ''),
        'description' => (string) ($p->description ?? ''),
        'unit_label' => (string) ($p->unit_label ?? 'Unidad'),
        'price' => (float) $p->price,
        'effective_price' => (float) $p->effectivePrice(),
        'is_weekly_offer' => (bool) $p->is_weekly_offer,
        'stock_qty' => (int) $p->stock_qty,
    ])->values();

    $featuredProduct = $weeklyOffers->first() ?: $products->first();

    $heroTitle = $tenant->hero_title ?: ($isB2B
        ? 'Suministros para tu negocio con reparto 24h en Mallorca'
        : 'Productos latinos seleccionados con pedido directo por WhatsApp');
    $heroSubtitle = $tenant->hero_subtitle ?: ($isB2B
        ? 'Consulta stock real, aprovecha las ofertas de la semana y tramita tu pedido sin registro en menos de un minuto.'
        : 'Explora nuestro catálogo por categorías, añade al carrito sin crear cuenta y confirma la entrega por WhatsApp.');
    $openingHours = $tenant->opening_hours ?: ($isB2B
        ? 'Lun–Sáb · 07:30 – 19:00 · Reparto 24h'
        : 'Lun–Sáb · 09:30 – 14:00 · 16:30 – 20:30');

    $deliveryEnabled = (bool) $catalogSettings->delivery_enabled;
    $pickupEnabled = (bool) $catalogSettings->pickup_enabled;
    $deliverySlotOptions = $catalogSettings->effectiveDeliverySlots();
    $pickupLabel = $catalogSettings->effectivePickupLabel();
    $deliveryFeeValue = $catalogSettings->delivery_fee !== null ? (float) $catalogSettings->delivery_fee : 0.0;
    $freeDeliveryFromValue = $catalogSettings->free_delivery_from !== null ? (float) $catalogSettings->free_delivery_from : null;
    $minOrderAmountValue = $catalogSettings->min_order_amount !== null ? (float) $catalogSettings->min_order_amount : null;
    $allowedPaymentMethods = $catalogSettings->effectivePaymentMethods();
    $selectedPaymentMethod = old('payment_method');
    if (! in_array($selectedPaymentMethod, $allowedPaymentMethods, true)) {
        $selectedPaymentMethod = $allowedPaymentMethods[0];
    }

    $defaultFulfilment = old('fulfilment');
    if (! in_array($defaultFulfilment, [\App\Models\CatalogOrder::FULFILMENT_DELIVERY, \App\Models\CatalogOrder::FULFILMENT_PICKUP], true)) {
        $defaultFulfilment = $deliveryEnabled
            ? \App\Models\CatalogOrder::FULFILMENT_DELIVERY
            : \App\Models\CatalogOrder::FULFILMENT_PICKUP;
    }
@endphp

<div
    x-data="catalogStorefront({
        products: @js($productsPayload),
        hasValidationErrors: @js($errors->any()),
        initialFulfilment: @js($defaultFulfilment),
        deliveryEnabled: @js($deliveryEnabled),
        pickupEnabled: @js($pickupEnabled),
        deliveryFee: @js($deliveryFeeValue),
        freeDeliveryFrom: @js($freeDeliveryFromValue),
        minOrderAmount: @js($minOrderAmountValue),
    })"
    x-init="init()"
    class="pb-24 sm:pb-0"
>
    {{-- 1. PORTADA / HERO --}}
    <section id="inicio" class="relative overflow-hidden border-b {{ $isB2B ? 'bg-gradient-to-br from-corp-950 via-corp-900 to-corp-800 text-white border-white/10 corp-grid' : 'bg-gradient-to-br from-sun-50 via-white to-terracotta-50/70 border-amber-200/70 warm-pattern' }}">
        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 lg:py-20">
            <div class="grid lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                <div class="lg:col-span-7 min-w-0 text-left">
                    <div class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-bold mb-5 {{ $isB2B ? 'bg-white/10 border-white/15 text-action-400' : 'bg-white border-sun-300 text-terracotta-700 shadow-sm' }}">
                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: var(--brand-color);"></span>
                        <span>{{ $openingHours }}</span>
                    </div>

                    <h1 class="font-display text-3xl sm:text-5xl font-bold tracking-tight leading-[1.08] {{ $isB2B ? 'text-white' : 'text-cocoa-900' }}">
                        {{ $heroTitle }}
                    </h1>

                    <p class="mt-4 text-sm sm:text-base leading-relaxed max-w-xl {{ $isB2B ? 'text-blue-100/85' : 'text-cocoa-700' }}">
                        {{ $heroSubtitle }}
                    </p>

                    <div class="mt-7 flex flex-col sm:flex-row gap-3">
                        <a
                            href="#catalogo"
                            class="catalog-btn-primary inline-flex items-center justify-center gap-2 font-bold text-sm sm:text-base px-6 py-3.5 rounded-xl shadow-sm"
                        >
                            Explorar catálogo y pedir
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/>
                            </svg>
                        </a>
                        @if ($weeklyOffers->isNotEmpty())
                            <a
                                href="#ofertas"
                                class="inline-flex items-center justify-center gap-2 border font-semibold text-sm sm:text-base px-6 py-3.5 rounded-xl transition-colors duration-150 {{ $isB2B ? 'border-white/20 bg-white/10 hover:bg-white/15 text-white' : 'border-amber-300 bg-sun-100 hover:bg-sun-300/60 text-cocoa-900' }}"
                            >
                                Ver ofertas de la semana
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Imagen principal o tarjeta editorial neutral --}}
                <div class="lg:col-span-5 min-w-0">
                    @if ($tenant->hero_image_path)
                        <div class="relative rounded-3xl overflow-hidden border aspect-[4/3] shadow-xl {{ $isB2B ? 'border-white/15 bg-corp-950' : 'border-amber-200 bg-white' }}">
                            <img
                                src="{{ asset('storage/' . $tenant->hero_image_path) }}"
                                alt="{{ $tenant->name }}"
                                class="w-full h-full object-cover"
                            >
                            @if ($featuredProduct)
                                <div class="absolute inset-x-4 bottom-4 rounded-2xl p-3.5 border backdrop-blur flex items-center justify-between gap-3 {{ $isB2B ? 'bg-corp-950/90 border-white/15 text-white' : 'bg-white/95 border-amber-200 text-cocoa-900' }}">
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold uppercase tracking-wider {{ $isB2B ? 'text-action-400' : 'text-terracotta-600' }}">Destacado</p>
                                        <p class="font-semibold text-sm truncate">{{ $featuredProduct->name }}</p>
                                    </div>
                                    <span class="font-display text-lg font-bold shrink-0 {{ $isB2B ? 'text-action-400' : 'text-terracotta-600' }}">
                                        {{ number_format($featuredProduct->effectivePrice(), 2, ',', '.') }} €
                                    </span>
                                </div>
                            @endif
                        </div>
                    @else
                        {{-- TODO: imagen pendiente (subir imagen principal de portada desde /app/{slug}/profile) --}}
                        <div class="rounded-3xl border aspect-[4/3] p-6 sm:p-8 flex flex-col justify-between relative overflow-hidden shadow-lg {{ $isB2B ? 'border-white/15 bg-white/10 text-white' : 'border-amber-200 bg-white text-cocoa-900' }}">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-[11px] font-bold uppercase tracking-[0.14em] {{ $isB2B ? 'text-action-400' : 'text-terracotta-600' }}">
                                    {{ $isB2B ? 'Distribución 24h · Sin registro' : 'Tienda local · Pedido WhatsApp' }}
                                </span>
                                <span
                                    class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                                    style="background-color: var(--brand-color); color: var(--brand-ink);"
                                    aria-hidden="true"
                                >
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>
                                    </svg>
                                </span>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <p class="font-display text-2xl font-bold">{{ $tenant->name }}</p>
                                    <p class="mt-1 text-xs {{ $isB2B ? 'text-blue-100/80' : 'text-cocoa-500' }}">
                                        {{ $tenant->address ?: 'Reparto en Mallorca · Confirmación inmediata sin cobro online' }}
                                    </p>
                                </div>

                                @if ($featuredProduct)
                                    <div class="rounded-2xl p-3.5 border flex items-center justify-between gap-3 {{ $isB2B ? 'bg-corp-950/75 border-white/15' : 'bg-sun-50 border-amber-200/80' }}">
                                        <div class="min-w-0">
                                            <p class="text-[10px] font-bold uppercase tracking-wider {{ $isB2B ? 'text-action-400' : 'text-terracotta-600' }}">
                                                {{ $featuredProduct->is_weekly_offer ? 'Oferta semanal' : 'Artículo destacado' }}
                                            </p>
                                            <p class="font-semibold text-sm truncate">{{ $featuredProduct->name }}</p>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <span class="font-display text-lg font-bold block {{ $isB2B ? 'text-action-400' : 'text-terracotta-600' }}">
                                                {{ number_format($featuredProduct->effectivePrice(), 2, ',', '.') }} €
                                            </span>
                                            @if ($featuredProduct->unit_label)
                                                <span class="text-[10px] {{ $isB2B ? 'text-blue-100/70' : 'text-cocoa-500' }}">{{ $featuredProduct->unit_label }}</span>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Franja de confianza --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-10 pt-8 border-t {{ $isB2B ? 'border-white/15' : 'border-amber-200/80' }}">
                <div class="rounded-2xl p-3.5 border {{ $isB2B ? 'bg-white/10 border-white/10' : 'bg-white border-amber-200/70' }}">
                    <p class="font-display text-xl sm:text-2xl font-bold">{{ $products->count() }}</p>
                    <p class="text-xs mt-0.5 {{ $isB2B ? 'text-blue-100/75' : 'text-cocoa-500' }}">Referencias activas</p>
                </div>
                <div class="rounded-2xl p-3.5 border {{ $isB2B ? 'bg-white/10 border-white/10' : 'bg-white border-amber-200/70' }}">
                    <p class="font-display text-xl sm:text-2xl font-bold">{{ $categories->count() }}</p>
                    <p class="text-xs mt-0.5 {{ $isB2B ? 'text-blue-100/75' : 'text-cocoa-500' }}">Categorías</p>
                </div>
                <div class="rounded-2xl p-3.5 border {{ $isB2B ? 'bg-white/10 border-white/10' : 'bg-white border-amber-200/70' }}">
                    <p class="font-display text-xl sm:text-2xl font-bold {{ $isB2B ? 'text-action-400' : 'text-terracotta-600' }}">{{ $isB2B ? '24h' : 'Sin cuenta' }}</p>
                    <p class="text-xs mt-0.5 {{ $isB2B ? 'text-blue-100/75' : 'text-cocoa-500' }}">{{ $isB2B ? 'Reparto en la isla' : 'Pedido en segundos' }}</p>
                </div>
                <div class="rounded-2xl p-3.5 border {{ $isB2B ? 'bg-white/10 border-white/10' : 'bg-white border-amber-200/70' }}">
                    <p class="font-display text-xl sm:text-2xl font-bold">WhatsApp</p>
                    <p class="text-xs mt-0.5 {{ $isB2B ? 'text-blue-100/75' : 'text-cocoa-500' }}">Confirmación sin cobro online</p>
                </div>
            </div>
        </div>
    </section>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-14">
        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold mb-1">Revisa los datos de tu pedido</p>
                <ul class="list-disc pl-5 space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 2. OFERTAS DE LA SEMANA --}}
        @if ($weeklyOffers->isNotEmpty())
            <section id="ofertas" class="scroll-mt-20 rounded-3xl border-2 p-5 sm:p-7 shadow-sm {{ $isB2B ? 'bg-gradient-to-r from-action-50 via-white to-corp-50 border-action-400/50' : 'bg-gradient-to-r from-sun-50 via-white to-terracotta-50/60 border-amber-300/70' }}">
                <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
                    <div>
                        <span class="inline-flex items-center text-[11px] font-bold uppercase tracking-wider px-3 py-1 rounded-full {{ $isB2B ? 'bg-action-500 text-white' : 'bg-terracotta-600 text-white' }}">
                            Ofertas de la semana
                        </span>
                        <h2 class="font-display text-2xl sm:text-3xl font-bold mt-2 {{ $isB2B ? 'text-corp-950' : 'text-cocoa-900' }}">
                            {{ $isB2B ? 'Precios especiales para reposición' : 'Productos destacados en promoción' }}
                        </h2>
                    </div>
                    <span class="text-xs font-semibold {{ $isB2B ? 'text-slate-600' : 'text-cocoa-500' }}">
                        {{ $weeklyOffers->count() }} {{ $weeklyOffers->count() === 1 ? 'artículo' : 'artículos' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($weeklyOffers as $offer)
                        <article class="rounded-2xl border bg-white p-4 flex flex-col justify-between gap-4 shadow-sm {{ $isB2B ? 'border-slate-200' : 'border-amber-200/80' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-[10px] font-bold uppercase tracking-wider {{ $isB2B ? 'text-action-600' : 'text-terracotta-600' }}">
                                        {{ $offer->category?->name }}
                                    </p>
                                    <h3 class="text-sm font-bold mt-0.5 leading-snug {{ $isB2B ? 'text-corp-950' : 'text-cocoa-900' }}">{{ $offer->name }}</h3>
                                    <p class="text-xs mt-1 {{ $isB2B ? 'text-slate-500' : 'text-cocoa-500' }}">{{ $offer->unit_label ?: 'Unidad' }}</p>
                                </div>

                                @if ($offer->photo_path)
                                    <img
                                        src="{{ asset('storage/' . $offer->photo_path) }}"
                                        alt="{{ $offer->name }}"
                                        loading="lazy"
                                        class="w-16 h-16 rounded-xl object-cover border shrink-0 {{ $isB2B ? 'border-slate-200' : 'border-amber-200' }}"
                                    >
                                @else
                                    {{-- TODO: imagen pendiente (opcional: subir foto del producto desde /app/{slug}/catalog-products) --}}
                                @endif
                            </div>

                            <div class="pt-3 border-t flex items-center justify-between gap-3 {{ $isB2B ? 'border-slate-100' : 'border-amber-100' }}">
                                <div>
                                    <span class="font-display text-lg font-bold {{ $isB2B ? 'text-corp-900' : 'text-terracotta-600' }}">
                                        {{ number_format($offer->effectivePrice(), 2, ',', '.') }} €
                                    </span>
                                    @if ($offer->promo_price && (float) $offer->promo_price < (float) $offer->price)
                                        <span class="text-xs line-through ml-1 {{ $isB2B ? 'text-slate-400' : 'text-cocoa-500' }}">
                                            {{ number_format((float) $offer->price, 2, ',', '.') }} €
                                        </span>
                                    @endif
                                </div>

                                <div class="shrink-0">
                                    <template x-if="qty({{ $offer->id }}) > 0">
                                        <div class="inline-flex items-center rounded-xl border {{ $isB2B ? 'border-slate-300 bg-slate-50' : 'border-amber-300 bg-sun-50' }}">
                                            <button type="button" @click="decrement({{ $offer->id }})" class="px-2.5 py-1.5 text-xs font-bold" aria-label="Quitar unidad">−</button>
                                            <span class="px-2 text-xs font-bold" x-text="qty({{ $offer->id }})"></span>
                                            <button type="button" @click="add({{ $offer->id }})" class="px-2.5 py-1.5 text-xs font-bold" aria-label="Añadir unidad">+</button>
                                        </div>
                                    </template>
                                    <template x-if="qty({{ $offer->id }}) === 0">
                                        <button
                                            type="button"
                                            @click="add({{ $offer->id }})"
                                            :disabled="{{ $offer->stock_qty <= 0 ? 'true' : 'false' }}"
                                            class="catalog-btn-primary px-3.5 py-2 rounded-xl text-xs font-bold disabled:opacity-40 disabled:cursor-not-allowed"
                                        >
                                            {{ $offer->stock_qty > 0 ? 'Añadir' : 'Agotado' }}
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 3. CATÁLOGO COMPLETO CON BÚSQUEDA Y CATEGORÍAS --}}
        <section id="catalogo" class="scroll-mt-20">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] {{ $isB2B ? 'text-corp-700' : 'text-terracotta-600' }}">
                        {{ $isB2B ? 'Almacén online en vivo' : 'Catálogo disponible' }}
                    </p>
                    <h2 class="font-display text-2xl sm:text-4xl font-bold mt-1 {{ $isB2B ? 'text-corp-950' : 'text-cocoa-900' }}">
                        {{ $isB2B ? 'Catálogo de suministros' : 'Todos los productos' }}
                    </h2>
                </div>
                <p class="text-xs font-semibold {{ $isB2B ? 'text-slate-500' : 'text-cocoa-500' }}" x-text="visibleProductsCount === 1 ? '1 producto disponible' : (visibleProductsCount + ' productos mostrados')"></p>
            </div>

            {{-- Barra de búsqueda, filtros y categorías --}}
            <div class="bg-white rounded-2xl border p-4 shadow-sm mb-6 space-y-3.5 {{ $isB2B ? 'border-slate-200' : 'border-amber-200/80' }}">
                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="flex-1 relative">
                        <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none {{ $isB2B ? 'text-slate-400' : 'text-cocoa-500' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input
                            type="search"
                            x-model.debounce.150ms="searchQuery"
                            placeholder="{{ $isB2B ? 'Buscar producto, formato o SKU...' : 'Buscar producto o formato (ej. harina, queso, café...)' }}"
                            aria-label="Buscar producto en el catálogo"
                            class="w-full rounded-xl border pl-10 pr-4 py-2.5 text-sm focus:outline-none {{ $isB2B ? 'bg-slate-50 border-slate-200 text-slate-900 focus:border-corp-600 focus:bg-white' : 'bg-sun-50/40 border-amber-200 text-cocoa-900 focus:border-terracotta-500 focus:bg-white' }}"
                        >
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($weeklyOffers->isNotEmpty())
                            <button
                                type="button"
                                @click="onlyOffers = !onlyOffers"
                                class="px-3.5 py-2 rounded-xl border text-xs font-bold transition-colors duration-150"
                                :class="onlyOffers
                                    ? '{{ $isB2B ? 'border-action-600 bg-action-500 text-white' : 'border-terracotta-600 bg-terracotta-600 text-white' }}'
                                    : '{{ $isB2B ? 'border-action-400/70 bg-action-50 text-action-700' : 'border-amber-300 bg-sun-50 text-terracotta-700' }}'"
                            >
                                Solo ofertas
                            </button>
                        @endif
                        <button
                            type="button"
                            @click="onlyInStock = !onlyInStock"
                            class="px-3.5 py-2 rounded-xl border text-xs font-bold transition-colors duration-150"
                            :class="onlyInStock
                                ? '{{ $isB2B ? 'border-corp-800 bg-corp-800 text-white' : 'border-cocoa-900 bg-cocoa-900 text-white' }}'
                                : '{{ $isB2B ? 'border-slate-200 bg-white text-slate-700' : 'border-amber-200 bg-white text-cocoa-700' }}'"
                        >
                            Solo disponibles
                        </button>
                        <button
                            type="button"
                            x-show="hasActiveFilters"
                            x-cloak
                            @click="resetFilters()"
                            class="px-2.5 py-2 text-xs font-bold underline {{ $isB2B ? 'text-corp-700' : 'text-terracotta-600' }}"
                        >
                            Limpiar
                        </button>
                    </div>
                </div>

                {{-- Categorías --}}
                <div class="flex gap-2 overflow-x-auto no-scrollbar pb-0.5" role="tablist" aria-label="Categorías del catálogo">
                    <button
                        type="button"
                        @click="selectedCategory = 'all'"
                        class="shrink-0 px-3.5 py-2 rounded-xl border text-xs font-bold transition-colors duration-150"
                        :class="selectedCategory === 'all'
                            ? '{{ $isB2B ? 'bg-corp-800 border-corp-800 text-white' : 'bg-cocoa-900 border-cocoa-900 text-white' }}'
                            : '{{ $isB2B ? 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100' : 'bg-sun-50/60 border-amber-200 text-cocoa-700 hover:bg-sun-100' }}'"
                    >
                        Todo el catálogo ({{ $products->count() }})
                    </button>
                    @foreach ($categories as $category)
                        <button
                            type="button"
                            @click="selectedCategory = {{ $category->id }}"
                            class="shrink-0 px-3.5 py-2 rounded-xl border text-xs font-bold transition-colors duration-150"
                            :class="selectedCategory === {{ $category->id }}
                                ? '{{ $isB2B ? 'bg-corp-800 border-corp-800 text-white' : 'bg-cocoa-900 border-cocoa-900 text-white' }}'
                                : '{{ $isB2B ? 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100' : 'bg-sun-50/60 border-amber-200 text-cocoa-700 hover:bg-sun-100' }}'"
                        >
                            {{ $category->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Parrilla de productos (SSR Blade + filtrado instantáneo Alpine.js) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" aria-live="polite">
                @forelse ($products as $product)
                    <article
                        x-show="productVisible({{ $product->id }})"
                        class="rounded-2xl border bg-white p-4 sm:p-5 flex flex-col justify-between gap-4 shadow-sm transition-colors duration-150 {{ $isB2B ? 'border-slate-200 hover:border-corp-600/60' : 'border-amber-200/80 hover:border-terracotta-500/60' }}"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-[10px] font-bold uppercase tracking-wider {{ $isB2B ? 'text-corp-700' : 'text-terracotta-600' }}">
                                            {{ $product->category?->name }}
                                        </span>
                                        @if ($product->is_weekly_offer)
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $isB2B ? 'bg-action-100 text-action-700' : 'bg-sun-100 text-terracotta-700' }}">
                                                Oferta
                                            </span>
                                        @endif
                                    </div>
                                    <h3 class="text-sm sm:text-base font-bold mt-1 leading-snug {{ $isB2B ? 'text-corp-950' : 'text-cocoa-900' }}">{{ $product->name }}</h3>
                                    @if ($product->sku && $isB2B)
                                        <p class="text-[11px] font-mono text-slate-400 mt-0.5">SKU: {{ $product->sku }}</p>
                                    @endif
                                </div>

                                @if ($product->photo_path)
                                    <img
                                        src="{{ asset('storage/' . $product->photo_path) }}"
                                        alt="{{ $product->name }}"
                                        loading="lazy"
                                        class="w-16 h-16 rounded-xl object-cover border shrink-0 {{ $isB2B ? 'border-slate-200' : 'border-amber-200' }}"
                                    >
                                @else
                                    {{-- TODO: imagen pendiente (opcional: subir foto del producto desde /app/{slug}/catalog-products) --}}
                                @endif
                            </div>

                            @if ($product->description)
                                <p class="mt-2.5 text-xs leading-relaxed {{ $isB2B ? 'text-slate-600' : 'text-cocoa-500' }}">{{ $product->description }}</p>
                            @endif

                            <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px]">
                                <span class="px-2 py-0.5 rounded-md font-medium {{ $isB2B ? 'bg-slate-100 text-slate-700' : 'bg-sun-50 text-cocoa-700 border border-amber-200/70' }}">
                                    {{ $product->unit_label ?: 'Unidad' }}
                                </span>
                                @if ($product->stock_qty > 5)
                                    <span class="px-2 py-0.5 rounded-md font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        {{ $isB2B ? 'Stock: ' . $product->stock_qty : 'Disponible' }}
                                    </span>
                                @elseif ($product->stock_qty > 0)
                                    <span class="px-2 py-0.5 rounded-md font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                        Últimas {{ $product->stock_qty }} uds
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        Agotado
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="pt-3 border-t flex items-center justify-between gap-3 {{ $isB2B ? 'border-slate-100' : 'border-amber-100' }}">
                            <div>
                                <span class="font-display text-lg font-bold {{ $isB2B ? 'text-corp-950' : 'text-cocoa-900' }}">
                                    {{ number_format($product->effectivePrice(), 2, ',', '.') }} €
                                </span>
                                @if ($product->promo_price && (float) $product->promo_price < (float) $product->price)
                                    <span class="block text-[11px] line-through {{ $isB2B ? 'text-slate-400' : 'text-cocoa-500' }}">
                                        {{ number_format((float) $product->price, 2, ',', '.') }} €
                                    </span>
                                @endif
                            </div>

                            <div class="shrink-0">
                                <template x-if="qty({{ $product->id }}) > 0">
                                    <div class="inline-flex items-center rounded-xl border {{ $isB2B ? 'border-slate-300 bg-slate-50' : 'border-amber-300 bg-sun-50' }}">
                                        <button type="button" @click="decrement({{ $product->id }})" class="px-2.5 py-1.5 text-xs font-bold" aria-label="Quitar unidad">−</button>
                                        <span class="px-2 text-xs font-bold" x-text="qty({{ $product->id }})"></span>
                                        <button type="button" @click="add({{ $product->id }})" class="px-2.5 py-1.5 text-xs font-bold" aria-label="Añadir unidad">+</button>
                                    </div>
                                </template>
                                <template x-if="qty({{ $product->id }}) === 0">
                                    <button
                                        type="button"
                                        @click="add({{ $product->id }})"
                                        :disabled="{{ $product->stock_qty <= 0 ? 'true' : 'false' }}"
                                        class="px-3.5 py-2 rounded-xl border text-xs font-bold transition-colors duration-150 disabled:opacity-40 disabled:cursor-not-allowed {{ $isB2B ? 'border-corp-800 bg-white text-corp-900 hover:bg-corp-800 hover:text-white' : 'border-terracotta-600 bg-white text-terracotta-700 hover:bg-terracotta-600 hover:text-white' }}"
                                    >
                                        {{ $product->stock_qty > 0 ? 'Añadir' : 'Agotado' }}
                                    </button>
                                </template>
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="text-sm sm:col-span-2 lg:col-span-3 {{ $isB2B ? 'text-slate-500' : 'text-cocoa-500' }}">
                        No hay productos publicados actualmente.
                    </p>
                @endforelse
            </div>

            <div x-show="visibleProductsCount === 0" x-cloak class="rounded-2xl border bg-white p-8 text-center mt-4 {{ $isB2B ? 'border-slate-200' : 'border-amber-200' }}">
                <p class="font-display text-lg font-bold">No hay productos que coincidan con tu búsqueda</p>
                <p class="text-xs mt-1 {{ $isB2B ? 'text-slate-500' : 'text-cocoa-500' }}">Prueba con otro término o limpia los filtros activos.</p>
            </div>
        </section>

        {{-- 4. GALERÍA OPCIONAL DEL NEGOCIO (solo visible si se subieron fotos en /app/{slug}/profile) --}}
        @if (! empty($galleryImages))
            <section id="galeria" class="scroll-mt-20">
                <div class="mb-6">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] {{ $isB2B ? 'text-corp-700' : 'text-terracotta-600' }}">Instalaciones y producto</p>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold mt-1 {{ $isB2B ? 'text-corp-950' : 'text-cocoa-900' }}">Galería</h2>
                </div>
                <x-public-gallery-lightbox
                    :images="$galleryImages"
                    :alt-prefix="'Imagen de ' . $tenant->name"
                    :figure-class="'rounded-2xl overflow-hidden border aspect-square ' . ($isB2B ? 'border-slate-200 bg-slate-100' : 'border-amber-200 bg-sun-50')"
                />
            </section>
        @endif

        {{-- 5. CARRITO Y FORMULARIO DE PEDIDO (SIN COBRO ONLINE) --}}
        <section id="checkout-pedido" class="scroll-mt-20 rounded-3xl border bg-white p-5 sm:p-8 shadow-sm overflow-hidden {{ $isB2B ? 'border-slate-200' : 'border-amber-200/80' }}">
            <div class="mb-6">
                <p class="text-xs font-bold uppercase tracking-[0.16em] {{ $isB2B ? 'text-action-600' : 'text-terracotta-600' }}">
                    {{ $isB2B ? 'Tramitación exprés 24h · Sin registro' : 'Pedido directo sin registro' }}
                </p>
                <h2 class="font-display text-2xl sm:text-3xl font-bold mt-1 {{ $isB2B ? 'text-corp-950' : 'text-cocoa-900' }}">
                    Resumen de tu pedido y datos de entrega
                </h2>
                <p class="text-xs sm:text-sm mt-1 {{ $isB2B ? 'text-slate-600' : 'text-cocoa-500' }}">
                    Pagas al recibir el pedido o al recogerlo. No se cobra nada online.
                </p>

                @if ($deliveryEnabled && ($deliveryFeeValue > 0 || $freeDeliveryFromValue !== null || ($minOrderAmountValue !== null && $minOrderAmountValue > 0)))
                    <div class="mt-4 flex flex-wrap gap-2 text-xs font-semibold">
                        @if ($deliveryFeeValue > 0)
                            <span class="inline-flex items-center px-3 py-1 rounded-full border {{ $isB2B ? 'bg-corp-50 border-blue-200 text-corp-900' : 'bg-sun-50 border-amber-200 text-cocoa-800' }}">
                                Envío a domicilio: {{ number_format($deliveryFeeValue, 2, ',', '.') }} €
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800">
                                Envío a domicilio gratis
                            </span>
                        @endif
                        @if ($freeDeliveryFromValue !== null && $deliveryFeeValue > 0)
                            <span class="inline-flex items-center px-3 py-1 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800">
                                Envío gratis desde {{ number_format($freeDeliveryFromValue, 2, ',', '.') }} €
                            </span>
                        @endif
                        @if ($minOrderAmountValue !== null && $minOrderAmountValue > 0)
                            <span class="inline-flex items-center px-3 py-1 rounded-full border {{ $isB2B ? 'bg-slate-100 border-slate-200 text-slate-700' : 'bg-terracotta-50 border-terracotta-200 text-terracotta-800' }}">
                                Pedido mínimo reparto: {{ number_format($minOrderAmountValue, 2, ',', '.') }} €
                            </span>
                        @endif
                        @if ($pickupEnabled)
                            <span class="inline-flex items-center px-3 py-1 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800">
                                {{ $pickupLabel }}: sin gastos ni mínimo
                            </span>
                        @endif
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ $storeRoute }}">
                @csrf

                <template x-for="(item, idx) in cartItems" :key="item.id">
                    <div>
                        <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.id">
                        <input type="hidden" :name="`items[${idx}][quantity]`" :value="item.quantity">
                    </div>
                </template>

                <div class="grid lg:grid-cols-12 gap-7 items-start">
                    {{-- Columna izquierda: datos de contacto y entrega --}}
                    <div class="lg:col-span-7 min-w-0 space-y-5">
                        {{-- Selector de forma de entrega --}}
                        <div>
                            <p class="block text-xs font-bold mb-2 {{ $isB2B ? 'text-slate-700' : 'text-cocoa-700' }}">Forma de entrega *</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @if ($deliveryEnabled)
                                    <label
                                        class="flex items-start gap-3 rounded-xl border p-3.5 cursor-pointer transition-colors"
                                        :class="fulfilment === 'delivery'
                                            ? '{{ $isB2B ? 'border-corp-600 bg-corp-50/70' : 'border-terracotta-500 bg-terracotta-50/60' }}'
                                            : '{{ $isB2B ? 'border-slate-200 bg-white' : 'border-amber-200 bg-white' }}'"
                                    >
                                        <input
                                            type="radio"
                                            name="fulfilment"
                                            value="delivery"
                                            x-model="fulfilment"
                                            class="mt-0.5"
                                        >
                                        <span class="min-w-0">
                                            <span class="block text-sm font-bold {{ $isB2B ? 'text-corp-950' : 'text-cocoa-900' }}">Reparto a domicilio</span>
                                            <span class="block text-xs mt-0.5 {{ $isB2B ? 'text-slate-600' : 'text-cocoa-500' }}">
                                                @if ($deliveryFeeValue > 0)
                                                    {{ number_format($deliveryFeeValue, 2, ',', '.') }} €@if ($freeDeliveryFromValue !== null) · Gratis desde {{ number_format($freeDeliveryFromValue, 2, ',', '.') }} €@endif
                                                @else
                                                    Envío gratuito
                                                @endif
                                            </span>
                                        </span>
                                    </label>
                                @endif
                                @if ($pickupEnabled)
                                    <label
                                        class="flex items-start gap-3 rounded-xl border p-3.5 cursor-pointer transition-colors"
                                        :class="fulfilment === 'pickup'
                                            ? '{{ $isB2B ? 'border-corp-600 bg-corp-50/70' : 'border-terracotta-500 bg-terracotta-50/60' }}'
                                            : '{{ $isB2B ? 'border-slate-200 bg-white' : 'border-amber-200 bg-white' }}'"
                                    >
                                        <input
                                            type="radio"
                                            name="fulfilment"
                                            value="pickup"
                                            x-model="fulfilment"
                                            class="mt-0.5"
                                        >
                                        <span class="min-w-0">
                                            <span class="block text-sm font-bold {{ $isB2B ? 'text-corp-950' : 'text-cocoa-900' }}">{{ $pickupLabel }}</span>
                                            <span class="block text-xs mt-0.5 text-emerald-700 font-semibold">Sin gastos ni pedido mínimo</span>
                                        </span>
                                    </label>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="customer_name" class="block text-xs font-bold mb-1.5 {{ $isB2B ? 'text-slate-700' : 'text-cocoa-700' }}">
                                    {{ $isB2B ? 'Nombre o razón social *' : 'Nombre completo *' }}
                                </label>
                                <input
                                    id="customer_name"
                                    name="customer_name"
                                    type="text"
                                    required
                                    value="{{ old('customer_name') }}"
                                    placeholder="{{ $isB2B ? 'Nombre de tu empresa o local' : 'Tu nombre y apellidos' }}"
                                    class="w-full rounded-xl border px-3.5 py-2.5 text-sm focus:outline-none {{ $isB2B ? 'border-slate-300 bg-white focus:border-corp-600' : 'border-amber-200 bg-sun-50/30 focus:border-terracotta-500' }}"
                                >
                            </div>
                            <div>
                                <label for="customer_phone" class="block text-xs font-bold mb-1.5 {{ $isB2B ? 'text-slate-700' : 'text-cocoa-700' }}">Teléfono / WhatsApp *</label>
                                <input
                                    id="customer_phone"
                                    name="customer_phone"
                                    type="tel"
                                    required
                                    value="{{ old('customer_phone') }}"
                                    placeholder="Ej. 600 123 456"
                                    class="w-full rounded-xl border px-3.5 py-2.5 text-sm focus:outline-none {{ $isB2B ? 'border-slate-300 bg-white focus:border-corp-600' : 'border-amber-200 bg-sun-50/30 focus:border-terracotta-500' }}"
                                >
                            </div>
                            <div class="sm:col-span-2">
                                <label for="customer_email" class="block text-xs font-bold mb-1.5 {{ $isB2B ? 'text-slate-700' : 'text-cocoa-700' }}">Correo electrónico (opcional)</label>
                                <input
                                    id="customer_email"
                                    name="customer_email"
                                    type="email"
                                    value="{{ old('customer_email') }}"
                                    placeholder="nombre@correo.com"
                                    class="w-full rounded-xl border px-3.5 py-2.5 text-sm focus:outline-none {{ $isB2B ? 'border-slate-300 bg-white focus:border-corp-600' : 'border-amber-200 bg-sun-50/30 focus:border-terracotta-500' }}"
                                >
                            </div>
                            <div x-show="fulfilment === 'delivery'" x-cloak>
                                <label for="delivery_zone" class="block text-xs font-bold mb-1.5 {{ $isB2B ? 'text-slate-700' : 'text-cocoa-700' }}">Dirección / Zona de entrega *</label>
                                <input
                                    id="delivery_zone"
                                    name="delivery_zone"
                                    type="text"
                                    :required="fulfilment === 'delivery'"
                                    :disabled="fulfilment !== 'delivery'"
                                    value="{{ old('delivery_zone') }}"
                                    placeholder="Calle, número, piso y localidad"
                                    class="w-full rounded-xl border px-3.5 py-2.5 text-sm focus:outline-none {{ $isB2B ? 'border-slate-300 bg-white focus:border-corp-600' : 'border-amber-200 bg-sun-50/30 focus:border-terracotta-500' }}"
                                >
                            </div>
                            <div x-show="fulfilment === 'delivery'" x-cloak>
                                <label for="delivery_slot" class="block text-xs font-bold mb-1.5 {{ $isB2B ? 'text-slate-700' : 'text-cocoa-700' }}">Franja de reparto *</label>
                                <select
                                    id="delivery_slot"
                                    name="delivery_slot"
                                    :required="fulfilment === 'delivery'"
                                    :disabled="fulfilment !== 'delivery'"
                                    class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm focus:outline-none {{ $isB2B ? 'border-slate-300 focus:border-corp-600' : 'border-amber-200 focus:border-terracotta-500' }}"
                                >
                                    @foreach ($deliverySlotOptions as $slot)
                                        <option value="{{ $slot }}" {{ old('delivery_slot') === $slot ? 'selected' : '' }}>{{ $slot }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if ($pickupEnabled)
                                <template x-if="fulfilment === 'pickup'">
                                    <input type="hidden" name="delivery_slot" value="{{ $pickupLabel }}">
                                </template>
                                <div x-show="fulfilment === 'pickup'" x-cloak class="sm:col-span-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <strong>{{ $pickupLabel }}</strong> — No necesitas indicar dirección de envío. Recogerás tu pedido directamente en la tienda sin gastos adicionales.
                                </div>
                            @endif
                            <div class="sm:col-span-2">
                                <p class="block text-xs font-bold mb-2 {{ $isB2B ? 'text-slate-700' : 'text-cocoa-700' }}">Forma de pago al entregar o recoger *</p>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                    @foreach ($allowedPaymentMethods as $methodKey)
                                        <label class="flex items-center gap-2.5 rounded-xl border px-3.5 py-2.5 text-xs font-semibold cursor-pointer bg-white {{ $isB2B ? 'border-slate-300 text-slate-800' : 'border-amber-200 text-cocoa-900' }}">
                                            <input
                                                type="radio"
                                                name="payment_method"
                                                value="{{ $methodKey }}"
                                                {{ $selectedPaymentMethod === $methodKey ? 'checked' : '' }}
                                                required
                                            >
                                            <span>{{ \App\Models\CatalogSetting::PAYMENT_METHODS[$methodKey] ?? $methodKey }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="mt-2 text-[11px] {{ $isB2B ? 'text-slate-500' : 'text-cocoa-500' }}">
                                    Pagas al recibir el pedido o al recogerlo. No se cobra nada online.
                                </p>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="notes" class="block text-xs font-bold mb-1.5 {{ $isB2B ? 'text-slate-700' : 'text-cocoa-700' }}">Observaciones de entrega o albarán (opcional)</label>
                                <textarea
                                    id="notes"
                                    name="notes"
                                    rows="2"
                                    placeholder="Timbre, horario de recepción o factura con NIF"
                                    class="w-full rounded-xl border px-3.5 py-2.5 text-sm focus:outline-none {{ $isB2B ? 'border-slate-300 bg-white focus:border-corp-600' : 'border-amber-200 bg-sun-50/30 focus:border-terracotta-500' }}"
                                >{{ old('notes') }}</textarea>
                            </div>
                        </div>

                        <div x-show="missingForMinimum > 0" x-cloak class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-900">
                            El pedido mínimo para reparto es de <span x-text="formatMoney(minOrderAmount)"></span> €. Te faltan <span x-text="formatMoney(missingForMinimum)"></span> € para poder enviarlo a domicilio.
                        </div>

                        <button
                            type="submit"
                            :disabled="cartItems.length === 0 || missingForMinimum > 0"
                            class="catalog-btn-primary w-full py-3.5 rounded-xl text-sm sm:text-base font-bold shadow-sm disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            Confirmar pedido (<span x-text="totalFormatted"></span> €)
                        </button>
                    </div>

                    {{-- Columna derecha: Carrito en vivo --}}
                    <aside class="lg:col-span-5 min-w-0 rounded-2xl border p-5 {{ $isB2B ? 'bg-corp-50/60 border-blue-200' : 'bg-sun-50/70 border-amber-200' }}">
                        <div class="flex items-center justify-between pb-3 mb-4 border-b {{ $isB2B ? 'border-blue-200' : 'border-amber-200' }}">
                            <h3 class="font-display text-lg font-bold {{ $isB2B ? 'text-corp-950' : 'text-cocoa-900' }}">Tu carrito</h3>
                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full {{ $isB2B ? 'bg-corp-900 text-white' : 'bg-cocoa-900 text-sun-300' }}" x-text="totalUnits + (totalUnits === 1 ? ' ud' : ' uds')"></span>
                        </div>

                        <div x-show="cartItems.length === 0" class="rounded-xl border border-dashed bg-white/80 p-5 text-center text-xs {{ $isB2B ? 'border-blue-200 text-slate-600' : 'border-amber-300 text-cocoa-500' }}">
                            Tu carrito está vacío. Añade uno o varios productos del catálogo superior para tramitar tu pedido.
                        </div>

                        <ul x-show="cartItems.length > 0" class="divide-y text-sm {{ $isB2B ? 'divide-blue-200/70' : 'divide-amber-200/70' }}">
                            <template x-for="item in cartItems" :key="item.id">
                                <li class="py-3 flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-xs sm:text-sm truncate" x-text="item.name"></p>
                                        <p class="text-[11px] opacity-75" x-text="formatMoney(item.effective_price) + ' € · ' + item.unit_label"></p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <div class="inline-flex items-center rounded-lg border bg-white {{ $isB2B ? 'border-slate-300' : 'border-amber-300' }}">
                                            <button type="button" @click="decrement(item.id)" class="px-2 py-1 text-xs font-bold" aria-label="Quitar">−</button>
                                            <span class="px-1.5 text-xs font-bold" x-text="item.quantity"></span>
                                            <button type="button" @click="add(item.id)" class="px-2 py-1 text-xs font-bold" aria-label="Añadir">+</button>
                                        </div>
                                        <span class="font-bold text-xs sm:text-sm w-16 text-right" x-text="formatMoney(item.effective_price * item.quantity) + ' €'"></span>
                                    </div>
                                </li>
                            </template>
                        </ul>

                        <div class="mt-4 pt-4 border-t space-y-1.5 {{ $isB2B ? 'border-blue-200' : 'border-amber-200' }}">
                            <div x-show="totalSavings > 0" x-cloak class="flex justify-between text-xs font-bold text-emerald-700">
                                <span>Ahorro en ofertas</span>
                                <span x-text="'−' + formatMoney(totalSavings) + ' €'"></span>
                            </div>
                            <div class="flex justify-between text-xs {{ $isB2B ? 'text-slate-600' : 'text-cocoa-700' }}">
                                <span>Subtotal productos</span>
                                <span class="font-semibold" x-text="subtotalFormatted + ' €'"></span>
                            </div>
                            <div class="flex justify-between text-xs {{ $isB2B ? 'text-slate-600' : 'text-cocoa-700' }}">
                                <span x-text="fulfilment === 'pickup' ? 'Recogida en tienda' : 'Gastos de envío'"></span>
                                <span class="font-semibold" :class="computedDeliveryFee === 0 ? 'text-emerald-700' : ''" x-text="computedDeliveryFee > 0 ? (formatMoney(computedDeliveryFee) + ' €') : 'Gratis'"></span>
                            </div>
                            <p x-show="remainingForFreeDelivery > 0" x-cloak class="text-[11px] font-medium text-emerald-700">
                                Añade <span x-text="formatMoney(remainingForFreeDelivery)"></span> € más para conseguir envío gratis.
                            </p>
                            <div class="flex items-baseline justify-between pt-1.5">
                                <span class="text-xs uppercase tracking-wider font-bold {{ $isB2B ? 'text-corp-900' : 'text-cocoa-700' }}">Total estimado</span>
                                <span class="font-display text-2xl font-bold {{ $isB2B ? 'text-corp-900' : 'text-terracotta-600' }}" x-text="totalFormatted + ' €'"></span>
                            </div>
                            <p class="text-[11px] pt-2 leading-relaxed {{ $isB2B ? 'text-slate-600' : 'text-cocoa-500' }}">
                                Los importes definitivos se calculan y validan en el servidor según tarifa vigente. Confirmación directa por WhatsApp sin cobro online.
                            </p>
                        </div>
                    </aside>
                </div>
            </form>
        </section>

        {{-- 6. CONTACTO Y REPARTO --}}
        <section id="contacto" class="scroll-mt-20 rounded-3xl p-6 sm:p-10 shadow-sm {{ $isB2B ? 'bg-corp-900 text-white' : 'bg-gradient-to-br from-terracotta-600 to-terracotta-800 text-white' }}">
            <div class="grid md:grid-cols-12 gap-8 items-center">
                <div class="md:col-span-7 min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] {{ $isB2B ? 'text-action-400' : 'text-sun-300' }}">Atención y reparto</p>
                    <h2 class="font-display text-2xl sm:text-4xl font-bold mt-1 text-white">
                        {{ $isB2B ? '¿Necesitas un pedido urgente o tarifa por volumen?' : '¿Buscas un producto concreto o entrega hoy?' }}
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed max-w-xl {{ $isB2B ? 'text-blue-100/85' : 'text-terracotta-100' }}">
                        Escríbenos directamente por WhatsApp o llámanos en horario de almacén para consultar stock, albaranes o rutas de entrega en Mallorca.
                    </p>

                    <div class="mt-6 flex flex-wrap gap-3">
                        @if ($whatsappUrl)
                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 px-5 py-3 rounded-xl text-sm font-bold shadow-sm transition-colors duration-150 {{ $isB2B ? 'bg-action-500 hover:bg-action-400 text-white' : 'bg-sun-400 hover:bg-sun-300 text-cocoa-900' }}"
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
                                class="inline-flex items-center gap-2 px-5 py-3 rounded-xl border border-white/20 bg-white/10 hover:bg-white/15 text-sm font-semibold text-white transition-colors duration-150"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                Llamar {{ $tenant->phone }}
                            </a>
                        @endif
                    </div>
                </div>

                <div class="md:col-span-5 min-w-0 rounded-2xl border border-white/15 bg-black/20 p-5 sm:p-6 space-y-4">
                    <p class="text-xs uppercase tracking-[0.14em] font-bold {{ $isB2B ? 'text-action-400' : 'text-sun-300' }}">Almacén y horario</p>
                    <p class="font-display font-bold text-xl text-white">{{ $tenant->name }}</p>

                    <dl class="space-y-3 text-sm text-white/90">
                        @if ($tenant->address)
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 mt-0.5 shrink-0 {{ $isB2B ? 'text-action-400' : 'text-sun-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                                </svg>
                                <div>
                                    <dt class="text-[11px] uppercase tracking-wider text-white/60">Dirección</dt>
                                    <dd class="mt-0.5">{{ $tenant->address }}</dd>
                                </div>
                            </div>
                        @endif

                        <div class="flex items-start gap-3">
                            <svg class="w-4 h-4 mt-0.5 shrink-0 {{ $isB2B ? 'text-action-400' : 'text-sun-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <div>
                                <dt class="text-[11px] uppercase tracking-wider text-white/60">Horario</dt>
                                <dd class="mt-0.5">{{ $openingHours }}</dd>
                            </div>
                        </div>

                        @if ($tenant->phone)
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 mt-0.5 shrink-0 {{ $isB2B ? 'text-action-400' : 'text-sun-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                <div>
                                    <dt class="text-[11px] uppercase tracking-wider text-white/60">Teléfono</dt>
                                    <dd class="mt-0.5">{{ $tenant->phone }}</dd>
                                </div>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>
        </section>
    </div>

    {{-- Barra fija inferior móvil --}}
    <div class="sm:hidden fixed inset-x-0 bottom-0 z-30 bg-white/95 backdrop-blur border-t px-4 py-2.5 {{ $isB2B ? 'border-slate-200' : 'border-amber-200' }}">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold truncate {{ $isB2B ? 'text-slate-500' : 'text-cocoa-500' }}" x-text="totalUnits > 0 ? (totalUnits + ' artículo(s) en carrito') : 'Añade productos al pedido'"></p>
                <p class="font-display text-base font-bold leading-tight {{ $isB2B ? 'text-corp-950' : 'text-cocoa-900' }}" x-text="'Total: ' + totalFormatted + ' €'"></p>
            </div>
            <a href="#checkout-pedido" class="catalog-btn-primary px-4 py-2.5 rounded-xl text-xs font-bold shrink-0">
                {{ $isB2B ? 'Ver pedido' : 'Finalizar pedido' }}
            </a>
        </div>
    </div>
</div>

<script>
function catalogStorefront(config) {
    return {
        products: config.products,
        fulfilment: config.initialFulfilment || (config.deliveryEnabled ? 'delivery' : 'pickup'),
        deliveryFee: Number(config.deliveryFee || 0),
        freeDeliveryFrom: config.freeDeliveryFrom !== null && config.freeDeliveryFrom !== undefined ? Number(config.freeDeliveryFrom) : null,
        minOrderAmount: config.minOrderAmount !== null && config.minOrderAmount !== undefined ? Number(config.minOrderAmount) : null,
        selectedCategory: 'all',
        searchQuery: '',
        onlyOffers: false,
        onlyInStock: false,
        cart: {},

        init() {
            if (config.hasValidationErrors) {
                setTimeout(() => {
                    document.getElementById('checkout-pedido')?.scrollIntoView({ behavior: 'smooth' });
                }, 50);
            }
        },

        get hasActiveFilters() {
            return this.selectedCategory !== 'all' || this.searchQuery.trim() !== '' || this.onlyOffers || this.onlyInStock;
        },

        resetFilters() {
            this.selectedCategory = 'all';
            this.searchQuery = '';
            this.onlyOffers = false;
            this.onlyInStock = false;
        },

        get filteredProducts() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.products.filter(p => {
                if (this.selectedCategory !== 'all' && p.category_id !== this.selectedCategory) return false;
                if (this.onlyOffers && !p.is_weekly_offer) return false;
                if (this.onlyInStock && p.stock_qty <= 0) return false;
                if (q !== '') {
                    const hay = (p.name + ' ' + p.sku + ' ' + p.description + ' ' + p.unit_label).toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                return true;
            });
        },

        get visibleProductsCount() {
            return this.filteredProducts.length;
        },

        productVisible(id) {
            return this.filteredProducts.some(p => p.id === id);
        },

        qty(id) {
            return this.cart[id] || 0;
        },

        add(id) {
            const product = this.products.find(p => p.id === id);
            if (!product || product.stock_qty <= 0) return;
            this.cart[id] = (this.cart[id] || 0) + 1;
        },

        decrement(id) {
            if (!this.cart[id]) return;
            if (this.cart[id] <= 1) {
                delete this.cart[id];
            } else {
                this.cart[id]--;
            }
        },

        get cartItems() {
            return Object.entries(this.cart)
                .filter(([, q]) => q > 0)
                .map(([id, quantity]) => {
                    const p = this.products.find(item => item.id === Number(id));
                    return p ? { ...p, quantity } : null;
                })
                .filter(Boolean);
        },

        get totalUnits() {
            return this.cartItems.reduce((sum, i) => sum + i.quantity, 0);
        },

        get totalSavings() {
            return this.cartItems.reduce((sum, i) => {
                const diff = Math.max(0, i.price - i.effective_price);
                return sum + (diff * i.quantity);
            }, 0);
        },

        formatMoney(val) {
            return Number(val || 0).toFixed(2).replace('.', ',');
        },

        get subtotalAmount() {
            return Math.round(
                this.cartItems.reduce((sum, i) => sum + (i.effective_price * i.quantity), 0) * 100
            ) / 100;
        },

        get subtotalFormatted() {
            return this.formatMoney(this.subtotalAmount);
        },

        get computedDeliveryFee() {
            if (this.fulfilment === 'pickup' || this.cartItems.length === 0) {
                return 0;
            }
            if (this.freeDeliveryFrom !== null && this.subtotalAmount >= this.freeDeliveryFrom) {
                return 0;
            }
            return Math.max(0, this.deliveryFee);
        },

        get remainingForFreeDelivery() {
            if (this.fulfilment !== 'delivery' || this.cartItems.length === 0 || this.deliveryFee <= 0 || this.freeDeliveryFrom === null) {
                return 0;
            }
            return Math.max(0, Math.round((this.freeDeliveryFrom - this.subtotalAmount) * 100) / 100);
        },

        get missingForMinimum() {
            if (this.fulfilment !== 'delivery' || this.cartItems.length === 0 || this.minOrderAmount === null || this.minOrderAmount <= 0) {
                return 0;
            }
            return Math.max(0, Math.round((this.minOrderAmount - this.subtotalAmount) * 100) / 100);
        },

        get totalFormatted() {
            return this.formatMoney(Math.round((this.subtotalAmount + this.computedDeliveryFee) * 100) / 100);
        },
    };
}
</script>
@endsection
