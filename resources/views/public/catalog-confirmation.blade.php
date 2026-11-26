@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', 'Pedido registrado · ' . $tenant->name)
@section('footer_left', $tenant->name . ($tenant->phone ? ' · Tel. ' . $tenant->phone : ''))

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-5 flex items-center justify-between">
            <span class="text-lg font-display font-bold text-[#121212]">{{ $tenant->name }}</span>
            <a href="{{ $backUrl }}" class="text-xs font-medium text-[#57534E] hover:text-[#121212]">Volver al catálogo</a>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10">
    <div class="editorial-card p-6 sm:p-8">
        <div class="inline-flex items-center gap-2 rounded-md bg-[#15803D]/10 text-[#15803D] px-3 py-1.5 text-xs font-semibold mb-5">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
            Pedido registrado
        </div>

        <h1 class="text-2xl sm:text-3xl font-display font-bold text-[#121212]">
            Hemos recibido tu pedido en {{ $tenant->name }}
        </h1>
        <p class="mt-2 text-sm text-[#57534E]">
            Puedes enviarlo ahora mismo por WhatsApp para agilizar la preparación y confirmar la entrega.
        </p>

        <div class="mt-6 rounded-md border border-[#E5E5E0] bg-[#F8F7F4] p-4 flex items-center justify-between">
            <span class="text-xs uppercase tracking-[0.12em] text-[#57534E] font-medium">Código de pedido</span>
            <span class="text-lg font-display font-bold text-[#121212] tracking-wider">{{ $order->order_code }}</span>
        </div>

        <ul class="mt-6 divide-y divide-[#E5E5E0] text-sm">
            @foreach ($order->items as $item)
                <li class="py-3 flex justify-between gap-4">
                    <span class="text-[#121212]"><strong>{{ $item->quantity }}x</strong> {{ $item->product_name }}</span>
                    <span class="font-medium text-[#121212]">{{ number_format((float) $item->line_total, 2, ',', '.') }} €</span>
                </li>
            @endforeach
            <li class="py-3 flex justify-between gap-4 font-display font-bold text-base text-[#121212]">
                <span>Total estimado</span>
                <span>{{ number_format((float) $order->total, 2, ',', '.') }} €</span>
            </li>
        </ul>

        <dl class="mt-4 pt-4 border-t border-[#E5E5E0] text-xs text-[#57534E] space-y-1">
            <div class="flex justify-between"><dt>Zona de reparto</dt><dd class="text-[#121212] font-medium">{{ $order->delivery_zone }}</dd></div>
            <div class="flex justify-between"><dt>Franja</dt><dd class="text-[#121212] font-medium">{{ $order->delivery_slot }}</dd></div>
            <div class="flex justify-between"><dt>Cliente</dt><dd class="text-[#121212] font-medium">{{ $order->customer->name }} · {{ $order->customer->phone }}</dd></div>
        </dl>

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn-brand px-5 py-2.5 rounded-md text-sm font-semibold">
                Confirmar pedido por WhatsApp
            </a>
            <a href="{{ $backUrl }}" class="px-5 py-2.5 rounded-md border border-[#E5E5E0] bg-white text-sm font-medium text-[#121212] hover:border-[#121212] transition-colors duration-150">
                Hacer otro pedido
            </a>
        </div>
    </div>
</div>
@endsection
