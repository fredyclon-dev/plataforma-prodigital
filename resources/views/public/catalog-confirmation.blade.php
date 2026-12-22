@extends('layouts.catalog', ['tenant' => $tenant, 'isB2B' => $isB2B ?? ($moduleKey === \App\Models\Module::KEY_DISTRIBUIDORA)])

@section('title', 'Pedido registrado · ' . $tenant->name)

@section('header')
    @php($b2b = $isB2B ?? ($moduleKey === \App\Models\Module::KEY_DISTRIBUIDORA))
    <header class="border-b bg-white {{ $b2b ? 'border-slate-200' : 'border-amber-200/70' }}">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ $backUrl }}" class="font-display text-lg font-bold truncate {{ $b2b ? 'text-corp-900' : 'text-cocoa-900' }}">
                {{ $tenant->name }}
            </a>
            <a href="{{ $backUrl }}" class="text-xs font-semibold shrink-0 transition-colors duration-150 {{ $b2b ? 'text-corp-700 hover:text-corp-950' : 'text-terracotta-600 hover:text-cocoa-900' }}">
                Volver al catálogo
            </a>
        </div>
    </header>
@endsection

@section('content')
@php($b2b = $isB2B ?? ($moduleKey === \App\Models\Module::KEY_DISTRIBUIDORA))
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <div class="rounded-3xl border bg-white p-6 sm:p-8 shadow-sm {{ $b2b ? 'border-slate-200' : 'border-amber-200/80' }}">
        <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 px-3.5 py-1.5 text-xs font-semibold mb-5">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
            Pedido registrado
        </div>

        <h1 class="font-display text-2xl sm:text-3xl font-bold {{ $b2b ? 'text-corp-950' : 'text-cocoa-900' }}">
            Hemos recibido tu pedido en {{ $tenant->name }}
        </h1>
        <p class="mt-2 text-sm {{ $b2b ? 'text-slate-600' : 'text-cocoa-500' }}">
            Pagas al recibir el pedido o al recogerlo. No se cobra nada online. Envía tu confirmación por WhatsApp para agilizar la preparación.
        </p>

        <div class="mt-6 rounded-2xl border p-4 flex items-center justify-between gap-4 {{ $b2b ? 'border-blue-200 bg-corp-50/70' : 'border-amber-200 bg-sun-50/70' }}">
            <span class="text-xs uppercase tracking-[0.12em] font-semibold {{ $b2b ? 'text-corp-800' : 'text-cocoa-700' }}">Código de pedido</span>
            <span class="font-display text-xl font-bold tracking-wider" style="color: var(--brand-color);">{{ $order->order_code }}</span>
        </div>

        <ul class="mt-6 divide-y text-sm {{ $b2b ? 'divide-slate-100' : 'divide-amber-100' }}">
            @foreach ($order->items as $item)
                <li class="py-3 flex justify-between gap-4">
                    <span class="{{ $b2b ? 'text-slate-900' : 'text-cocoa-900' }}">
                        <strong>{{ $item->quantity }}x</strong> {{ $item->product_name }}
                        <span class="text-xs opacity-65">({{ number_format((float) $item->unit_price, 2, ',', '.') }} €/ud)</span>
                    </span>
                    <span class="font-semibold shrink-0 {{ $b2b ? 'text-corp-950' : 'text-cocoa-900' }}">{{ number_format((float) $item->line_total, 2, ',', '.') }} €</span>
                </li>
            @endforeach
            <li class="py-3 flex justify-between gap-4 text-sm {{ $b2b ? 'text-slate-600' : 'text-cocoa-700' }}">
                <span>Subtotal productos</span>
                <span class="font-semibold">{{ number_format((float) $order->subtotal, 2, ',', '.') }} €</span>
            </li>
            <li class="py-3 flex justify-between gap-4 text-sm {{ $b2b ? 'text-slate-600' : 'text-cocoa-700' }}">
                <span>Gastos de envío</span>
                <span class="font-semibold {{ (float) $order->delivery_fee <= 0 ? 'text-emerald-700' : '' }}">
                    {{ (float) $order->delivery_fee > 0 ? number_format((float) $order->delivery_fee, 2, ',', '.') . ' €' : 'Gratis' }}
                </span>
            </li>
            <li class="py-3.5 flex justify-between gap-4 font-display font-bold text-base {{ $b2b ? 'text-corp-950' : 'text-cocoa-900' }}">
                <span>Total del pedido</span>
                <span>{{ number_format((float) $order->total, 2, ',', '.') }} €</span>
            </li>
        </ul>

        <dl class="mt-4 pt-4 border-t text-sm space-y-2 {{ $b2b ? 'border-slate-200' : 'border-amber-200/80' }}">
            <div class="flex justify-between gap-4">
                <dt class="{{ $b2b ? 'text-slate-500' : 'text-cocoa-500' }}">Forma de entrega</dt>
                <dd class="font-semibold text-right {{ $b2b ? 'text-slate-900' : 'text-cocoa-900' }}">{{ $order->fulfilmentLabel() }}</dd>
            </div>
            @if ($order->delivery_zone)
                <div class="flex justify-between gap-4">
                    <dt class="{{ $b2b ? 'text-slate-500' : 'text-cocoa-500' }}">Dirección / Zona</dt>
                    <dd class="font-semibold text-right {{ $b2b ? 'text-slate-900' : 'text-cocoa-900' }}">{{ $order->delivery_zone }}</dd>
                </div>
            @endif
            <div class="flex justify-between gap-4">
                <dt class="{{ $b2b ? 'text-slate-500' : 'text-cocoa-500' }}">Franja</dt>
                <dd class="font-semibold text-right {{ $b2b ? 'text-slate-900' : 'text-cocoa-900' }}">{{ $order->delivery_slot }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="{{ $b2b ? 'text-slate-500' : 'text-cocoa-500' }}">Forma de pago</dt>
                <dd class="font-semibold text-right {{ $b2b ? 'text-slate-900' : 'text-cocoa-900' }}">{{ $order->paymentMethodLabel() }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="{{ $b2b ? 'text-slate-500' : 'text-cocoa-500' }}">Cliente</dt>
                <dd class="font-semibold text-right {{ $b2b ? 'text-slate-900' : 'text-cocoa-900' }}">{{ $order->customer->name }} · {{ $order->customer->phone }}</dd>
            </div>
            @if ($order->notes)
                <div class="flex justify-between gap-4">
                    <dt class="{{ $b2b ? 'text-slate-500' : 'text-cocoa-500' }}">Observaciones</dt>
                    <dd class="font-medium text-right {{ $b2b ? 'text-slate-900' : 'text-cocoa-900' }}">{{ $order->notes }}</dd>
                </div>
            @endif
            @if ($tenant->address)
                <div class="flex justify-between gap-4">
                    <dt class="{{ $b2b ? 'text-slate-500' : 'text-cocoa-500' }}">Dirección almacén</dt>
                    <dd class="font-medium text-right {{ $b2b ? 'text-slate-900' : 'text-cocoa-900' }}">{{ $tenant->address }}</dd>
                </div>
            @endif
        </dl>

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="catalog-btn-primary px-5 py-2.5 rounded-xl text-sm font-bold inline-flex items-center gap-2 shadow-sm">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                </svg>
                Confirmar pedido por WhatsApp
            </a>
            <a href="{{ $backUrl }}" class="px-5 py-2.5 rounded-xl border bg-white text-sm font-semibold transition-colors duration-150 {{ $b2b ? 'border-slate-300 text-corp-900 hover:border-corp-900' : 'border-amber-300 text-cocoa-900 hover:border-cocoa-900' }}">
                Hacer otro pedido
            </a>
        </div>
    </div>
</div>
@endsection
