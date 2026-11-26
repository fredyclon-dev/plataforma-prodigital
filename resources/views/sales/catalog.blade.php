@extends('layouts.editorial', ['brandColor' => '#1B4332'])

@section('title', 'Catálogo Comercial · ProDigital Mallorca')
@section('footer_left', 'ProDigital Mallorca · Catálogo Comercial Interno (Solo entornos demo)')

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <span class="font-display font-bold text-lg text-[#121212] tracking-tight">ProDigital</span>
                <span class="hidden sm:inline-block h-4 w-px bg-[#E5E5E0]"></span>
                <span class="hidden sm:inline-block text-xs font-medium uppercase tracking-[0.12em] text-[#57534E]">
                    Dossier Comercial · Edición Mallorca
                </span>
            </div>

            <div class="flex items-center gap-3">
                <span class="hidden md:inline text-xs text-[#57534E]">{{ $user?->name }}</span>
                @if ($user?->is_superadmin)
                    <a href="{{ url('/admin') }}" class="px-3 py-1.5 rounded-md border border-[#E5E5E0] text-xs font-medium text-[#121212] hover:border-[#121212] transition-colors duration-150">
                        Panel /admin
                    </a>
                @endif
                <form method="POST" action="{{ route('sales.logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-md border border-[#E5E5E0] text-xs font-medium text-[#57534E] hover:text-[#121212] hover:border-[#121212] transition-colors duration-150">
                        Salir
                    </button>
                </form>
            </div>
        </div>
    </header>
@endsection

@section('content')
@php
    $totalPages = count($spreads) + 1;
@endphp

<div
    class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8"
    x-data="salesMagazine({ totalPages: {{ $totalPages }} })"
    @keydown.window.arrow-right.prevent="next()"
    @keydown.window.arrow-left.prevent="prev()"
    @touchstart.passive="onTouchStart($event)"
    @touchend.passive="onTouchEnd($event)"
>
    {{-- Índice rápido de sectores + control de página --}}
    <div class="mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 -mx-1 px-1">
            <button
                type="button"
                @click="goTo(0)"
                class="shrink-0 px-3 py-1.5 rounded-md border text-xs font-medium transition-colors duration-150"
                :class="currentPage === 0 ? 'border-[#121212] bg-[#121212] text-white' : 'border-[#E5E5E0] bg-white text-[#57534E] hover:text-[#121212]'"
            >
                00 · Portada
            </button>
            @foreach ($spreads as $idx => $spread)
                <button
                    type="button"
                    @click="goTo({{ $idx + 1 }})"
                    class="shrink-0 px-3 py-1.5 rounded-md border text-xs font-medium transition-colors duration-150"
                    :class="currentPage === {{ $idx + 1 }} ? 'border-[#121212] bg-[#121212] text-white' : 'border-[#E5E5E0] bg-white text-[#57534E] hover:text-[#121212]'"
                >
                    {{ $spread['number'] }} · {{ $spread['short_label'] }}
                </button>
            @endforeach
        </div>

        <div class="flex items-center justify-between lg:justify-end gap-2 shrink-0">
            <span class="text-xs font-mono text-[#57534E] mr-2">
                Pliego <strong class="text-[#121212]" x-text="String(currentPage + 1).padStart(2, '0')"></strong> / {{ str_pad((string) $totalPages, 2, '0', STR_PAD_LEFT) }}
            </span>
            <button
                type="button"
                @click="prev()"
                :disabled="currentPage === 0"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-md border border-[#E5E5E0] bg-white text-xs font-semibold text-[#121212] hover:border-[#121212] disabled:opacity-40 disabled:cursor-not-allowed transition-colors duration-150"
            >
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="15 18 9 12 15 6"/>
                </svg>
                Anterior
            </button>
            <button
                type="button"
                @click="next()"
                :disabled="currentPage === totalPages - 1"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-md border border-[#121212] bg-[#121212] text-xs font-semibold text-white hover:opacity-90 disabled:opacity-40 disabled:cursor-not-allowed transition-colors duration-150"
            >
                Siguiente
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="9 18 15 12 9 6"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- PLIEGO 00: PORTADA EDITORIAL --}}
    <article
        x-show="currentPage === 0"
        class="editorial-card overflow-hidden"
    >
        <div class="p-6 sm:p-10 border-b border-[#E5E5E0]">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs uppercase tracking-[0.14em] text-[#57534E] font-semibold mb-4">
                <span>ProDigital Mallorca · Catálogo Modular</span>
                <span>8 Sectores · Demos en Vivo</span>
            </div>
            <h1 class="text-3xl sm:text-5xl font-display font-bold text-[#121212] leading-[1.08] max-w-3xl">
                Software operativo con marca propia para negocios locales, listo hoy sin mantenimiento.
            </h1>
            <p class="mt-5 text-sm sm:text-base text-[#57534E] max-w-2xl leading-relaxed">
                Cada negocio recibe su web pública móvil para captar reservas, pedidos o presupuestos y un panel privado aislado. Contratación en 3 minutos con firma electrónica eIDAS (Yousign), cobro SEPA mediante Stripe y soporte directo en Mallorca.
            </p>

            <div class="mt-7 grid grid-cols-2 sm:grid-cols-4 gap-3 pt-6 border-t border-[#E5E5E0] text-left">
                <div>
                    <p class="text-xs uppercase tracking-wider text-[#57534E]">Despliegue</p>
                    <p class="mt-1 text-lg font-display font-bold text-[#121212]">En el día</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wider text-[#57534E]">Comisiones</p>
                    <p class="mt-1 text-lg font-display font-bold text-[#121212]">0 % por reserva</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wider text-[#57534E]">Seguridad</p>
                    <p class="mt-1 text-lg font-display font-bold text-[#121212]">RGPD y eIDAS</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wider text-[#57534E]">Soporte</p>
                    <p class="mt-1 text-lg font-display font-bold text-[#121212]">Local Mallorca</p>
                </div>
            </div>
        </div>

        {{-- Dos ventajas transversales destacadas --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-[#E5E5E0] bg-[#F8F7F4]/60 border-b border-[#E5E5E0]">
            <div class="p-6 sm:p-8">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="text-xs font-semibold uppercase tracking-[0.12em] text-[#1B4332]">Ventaja transversal 01</span>
                    <span class="px-2.5 py-0.5 rounded bg-[#15803D]/10 text-[#15803D] text-[11px] font-semibold">Incluida en agendas</span>
                </div>
                <h2 class="text-xl font-display font-bold text-[#121212]">Sincronización de Calendario (.ics y Google Calendar)</h2>
                <p class="mt-2 text-sm text-[#57534E] leading-relaxed">
                    El dueño conecta su agenda directamente a Google Calendar, Apple Calendar o Outlook con un enlace privado revocable en 1 clic, sin instalar aplicaciones externas. Cumplimiento estricto RGPD: el feed nunca expone teléfonos, correos ni notas privadas.
                </p>
                <p class="mt-3 text-xs text-[#121212] font-medium">
                    Además, el cliente final recibe botón directo "Añadir a Google Calendar" y descarga .ics en su confirmación.
                </p>
            </div>

            <div class="p-6 sm:p-8">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="text-xs font-semibold uppercase tracking-[0.12em] text-[#1B4332]">Ventaja transversal 02</span>
                    <span class="px-2.5 py-0.5 rounded bg-[#121212]/10 text-[#121212] text-[11px] font-semibold">Módulo +{{ number_format($tesoreriaPrice, 2, ',', '.') }} €/mes</span>
                </div>
                <h2 class="text-xl font-display font-bold text-[#121212]">Control de Caja y Tesorería para Gestoría</h2>
                <p class="mt-2 text-sm text-[#57534E] leading-relaxed">
                    Resumen mensual en vivo de ingresos, gastos y balance neto en el panel del negocio. Registra automáticamente ingresos al completar citas o entregar pedidos (sin duplicados) y descarga un archivo CSV compatible con Excel en España listo para enviar a la gestoría.
                </p>
                <p class="mt-3 text-xs text-[#121212] font-medium">
                    Aislamiento estricto por negocio: la exportación incluye exclusivamente los apuntes del propio cliente.
                </p>
            </div>
        </div>

        {{-- Directorio de pliegos --}}
        <div class="p-6 sm:p-8">
            <div class="flex items-baseline justify-between mb-4">
                <h2 class="text-sm font-display font-bold uppercase tracking-[0.1em] text-[#121212]">Índice de modalidades (8 pliegos interactivos)</h2>
                <span class="text-xs text-[#57534E] hidden sm:inline">Usa las flechas del teclado o desliza para cambiar de página</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach ($spreads as $idx => $spread)
                    <button
                        type="button"
                        @click="goTo({{ $idx + 1 }})"
                        class="text-left p-4 rounded-md border border-[#E5E5E0] bg-white hover:border-[#121212] transition-colors duration-150"
                    >
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-xs font-mono text-[#57534E]">{{ $spread['number'] }}</span>
                            <span class="text-xs font-display font-bold text-[#121212]">{{ number_format($spread['monthly_price'], 0, ',', '.') }} €/mes</span>
                        </div>
                        <p class="mt-1.5 text-sm font-display font-bold text-[#121212]">{{ $spread['short_label'] }}</p>
                        <p class="mt-0.5 text-xs text-[#57534E] truncate">{{ $spread['demo_tenant']?->name ?? 'Demo pendiente' }}</p>
                    </button>
                @endforeach
            </div>
        </div>
    </article>

    {{-- PLIEGOS 01..08: SECTORES --}}
    @foreach ($spreads as $idx => $spread)
        @php
            $accent = $spread['demo_tenant']?->brand_color ?: '#1B4332';
        @endphp
        <article
            x-show="currentPage === {{ $idx + 1 }}"
            x-cloak
            class="editorial-card overflow-hidden"
        >
            {{-- Cabecera del pliego --}}
            <div class="p-6 sm:p-8 border-b border-[#E5E5E0] flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5 text-xs uppercase tracking-[0.12em] text-[#57534E] font-semibold">
                        <span class="w-2.5 h-2.5 rounded-sm inline-block" style="background-color: {{ $accent }};"></span>
                        <span>Pliego {{ $spread['number'] }} · {{ $spread['category_tag'] }}</span>
                        <span>·</span>
                        <span class="font-mono normal-case">{{ $spread['route_pattern'] }}</span>
                    </div>
                    <h2 class="mt-2 text-2xl sm:text-3xl font-display font-bold text-[#121212]">
                        {{ $spread['sector_title'] }}
                    </h2>
                    @if ($spread['demo_tenant'])
                        <p class="mt-1 text-xs text-[#57534E]">
                            Entorno demo activo: <strong class="text-[#121212]">{{ $spread['demo_tenant']->name }}</strong> ({{ $spread['demo_tenant']->slug }})
                        </p>
                    @endif
                </div>

                <div class="text-left sm:text-right shrink-0">
                    <p class="text-[11px] uppercase tracking-[0.1em] text-[#57534E]">Cuota mensual SaaS</p>
                    <p class="text-2xl sm:text-3xl font-display font-bold text-[#121212]">
                        {{ number_format($spread['monthly_price'], 2, ',', '.') }} €<span class="text-xs font-normal text-[#57534E]">/mes</span>
                    </p>
                </div>
            </div>

            {{-- Doble columna tipo revista --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-[#E5E5E0]">
                {{-- Columna izquierda: Experiencia Usuario Final --}}
                <div class="p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#57534E] mb-2">
                            A · Experiencia Usuario Final
                        </p>
                        <h3 class="text-lg font-display font-bold text-[#121212]">
                            Lo que ve y usa el cliente del negocio
                        </h3>
                        <p class="mt-2.5 text-sm text-[#57534E] leading-relaxed">
                            {{ $spread['customer_summary'] }}
                        </p>

                        <ol class="mt-5 space-y-2.5 text-sm text-[#121212]">
                            @foreach ($spread['customer_steps'] as $stepIndex => $stepText)
                                <li class="flex items-start gap-2.5">
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded border border-[#E5E5E0] bg-[#F8F7F4] text-[11px] font-mono font-semibold shrink-0 mt-0.5">
                                        {{ $stepIndex + 1 }}
                                    </span>
                                    <span class="text-xs sm:text-sm text-[#121212] leading-snug">{{ $stepText }}</span>
                                </li>
                            @endforeach
                        </ol>

                        {{-- Esquema limpio de interfaz móvil --}}
                        <div class="mt-6 rounded-md border border-[#E5E5E0] bg-[#F8F7F4] p-4">
                            <div class="flex items-center justify-between pb-2.5 mb-2.5 border-b border-[#E5E5E0]">
                                <span class="text-xs font-display font-bold text-[#121212]">{{ $spread['demo_tenant']?->name ?? $spread['short_label'] }}</span>
                                <span class="text-[11px] font-mono text-[#57534E]">{{ $spread['route_pattern'] }}</span>
                            </div>
                            <div class="space-y-2">
                                @foreach ($spread['wireframe_items'] as $wfItem)
                                    <div class="rounded border border-[#E5E5E0] bg-white px-3 py-2 text-xs text-[#121212] flex items-center justify-between">
                                        <span>{{ $wfItem }}</span>
                                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $accent }};"></span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-[#E5E5E0] flex flex-wrap items-center justify-between gap-3">
                        @if ($spread['public_url'])
                            <a
                                href="{{ $spread['public_url'] }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-md text-sm font-semibold text-white transition-opacity duration-150 hover:opacity-90"
                                style="background-color: {{ $accent }};"
                            >
                                Abrir Web Usuario Final
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
                                </svg>
                            </a>
                            <span class="text-[11px] font-mono text-[#57534E]">{{ parse_url($spread['public_url'], PHP_URL_PATH) }}</span>
                        @else
                            <span class="text-xs text-[#B45309]">Demo no configurada todavía para este sector.</span>
                        @endif
                    </div>
                </div>

                {{-- Columna derecha: Panel del Negocio y Ventajas --}}
                <div class="p-6 sm:p-8 flex flex-col justify-between gap-6 bg-[#F8F7F4]/40">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#57534E] mb-2">
                            B · Panel del Negocio (/app) y Ventajas
                        </p>
                        <h3 class="text-lg font-display font-bold text-[#121212]">
                            Lo que controla el propietario cada día
                        </h3>
                        <p class="mt-2.5 text-sm text-[#57534E] leading-relaxed">
                            {{ $spread['business_summary'] }}
                        </p>

                        <ul class="mt-5 space-y-2.5">
                            @foreach ($spread['business_benefits'] as $benefit)
                                <li class="flex items-start gap-2.5 text-xs sm:text-sm text-[#121212]">
                                    <svg class="w-4 h-4 text-[#15803D] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                    <span>{{ $benefit }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-6 rounded-md border border-[#E5E5E0] bg-white p-4 space-y-2 text-xs text-[#57534E]">
                            <div class="flex items-center justify-between">
                                <span>Módulo {{ $spread['short_label'] }}</span>
                                <strong class="text-[#121212]">{{ number_format($spread['monthly_price'], 2, ',', '.') }} €/mes</strong>
                            </div>
                            @if ($spread['has_calendar_ics'])
                                <div class="flex items-center justify-between">
                                    <span>Sincronización Calendario (.ics / Google)</span>
                                    <strong class="text-[#15803D]">Incluida</strong>
                                </div>
                            @endif
                            <div class="flex items-center justify-between">
                                <span>Add-on Control de Caja y CSV Gestoría</span>
                                <strong class="text-[#121212]">+{{ number_format($tesoreriaPrice, 2, ',', '.') }} €/mes</strong>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-[#E5E5E0] flex flex-wrap items-center justify-between gap-3">
                        <a
                            href="{{ $spread['register_url'] }}"
                            class="btn-brand px-5 py-2.5 rounded-md text-sm font-semibold inline-flex items-center gap-2"
                        >
                            Iniciar Alta de Cliente
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </a>
                        <span class="text-[11px] font-mono text-[#57534E]">/registro?module={{ $spread['key'] }}</span>
                    </div>
                </div>
            </div>
        </article>
    @endforeach

    {{-- Navegación inferior rápida --}}
    <div class="mt-6 flex items-center justify-between text-xs text-[#57534E]">
        <p>Desliza en pantalla táctil o usa las teclas izquierda y derecha para pasar de pliego.</p>
        <button type="button" @click="goTo(0)" x-show="currentPage > 0" class="font-semibold text-[#121212] hover:underline">
            Volver a portada
        </button>
    </div>
</div>

<script>
function salesMagazine(config) {
    return {
        currentPage: 0,
        totalPages: config.totalPages,
        touchStartX: 0,

        goTo(page) {
            if (page >= 0 && page < this.totalPages) {
                this.currentPage = page;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
        next() {
            this.goTo(this.currentPage + 1);
        },
        prev() {
            this.goTo(this.currentPage - 1);
        },
        onTouchStart(event) {
            if (event.changedTouches && event.changedTouches.length > 0) {
                this.touchStartX = event.changedTouches[0].screenX;
            }
        },
        onTouchEnd(event) {
            if (!event.changedTouches || event.changedTouches.length === 0) return;
            const deltaX = event.changedTouches[0].screenX - this.touchStartX;
            if (deltaX < -50) {
                this.next();
            } else if (deltaX > 50) {
                this.prev();
            }
        },
    };
}
</script>
@endsection
