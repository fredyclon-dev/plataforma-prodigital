@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', ($isB2B ? 'Catálogo mayorista y reparto 24h · ' : 'Catálogo y pedidos · ') . $tenant->name)
@section('footer_left', $tenant->name . ($tenant->phone ? ' · Tel. ' . $tenant->phone : ''))

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-10 h-10 rounded-md flex items-center justify-center text-sm font-display font-bold text-white shrink-0" style="background-color: var(--brand-color);">
                    {{ strtoupper(substr($tenant->name, 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl font-display font-bold text-[#121212] truncate">{{ $tenant->name }}</h1>
                    <p class="text-xs text-[#57534E] truncate">
                        {{ $isB2B ? 'Distribución 24h en Mallorca · Pedidos B2B y minorista' : 'Catálogo directo · Pedido sin registro y confirmación por WhatsApp' }}
                    </p>
                </div>
            </div>
            @if ($tenant->phone)
                <a href="tel:{{ preg_replace('/\s+/', '', $tenant->phone) }}" class="hidden sm:inline-flex text-xs font-medium text-[#57534E] hover:text-[#121212]">
                    {{ $tenant->phone }}
                </a>
            @endif
        </div>
    </header>
@endsection

@section('content')
@php
    $productsPayload = $products->map(fn ($p) => [
        'id' => $p->id,
        'category_id' => $p->category_id,
        'name' => $p->name,
        'unit_label' => $p->unit_label,
        'price' => (float) $p->effectivePrice(),
        'stock_qty' => (int) $p->stock_qty,
    ])->values();
@endphp

<div
    class="max-w-4xl mx-auto px-4 sm:px-6 py-8 pb-28 sm:pb-14"
    x-data="catalogCart({ products: @js($productsPayload) })"
>
    <div class="mb-8 text-left">
        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#57534E] mb-2">
            {{ $isB2B ? 'Catálogo profesional · Reparto en 24h' : 'Tienda local en Mallorca' }}
        </p>
        <h2 class="text-2xl sm:text-3xl font-display font-bold text-[#121212] leading-tight">
            {{ $isB2B ? 'Pedidos directos en ' . $tenant->name : 'Haz tu pedido en ' . $tenant->name }}
        </h2>
        <p class="mt-2 text-sm text-[#57534E]">
            {{ $isB2B ? 'Consulta stock real, ofertas de la semana y reserva tu franja de reparto en la isla.' : 'Añade productos al carrito sin crear cuenta y confirma la entrega por WhatsApp.' }}
        </p>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-[#B91C1C]/30 bg-[#B91C1C]/10 px-4 py-3 text-sm text-[#B91C1C]">
            <p class="font-semibold mb-1">Revisa los datos de tu pedido</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Ofertas de la semana --}}
    @if ($weeklyOffers->isNotEmpty())
        <section class="mb-8">
            <div class="flex items-baseline justify-between mb-3">
                <h3 class="text-sm font-display font-bold uppercase tracking-[0.08em] text-[#121212]">
                    {{ $isB2B ? 'Ofertas de la semana' : 'Ofertas destacadas' }}
                </h3>
                <span class="text-xs text-[#57534E]">{{ $weeklyOffers->count() }} artículos</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($weeklyOffers as $offer)
                    <div class="editorial-card p-4 flex items-center justify-between gap-4 border-l-2" style="border-left-color: var(--brand-color);">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[#121212] truncate">{{ $offer->name }}</p>
                            <p class="text-xs text-[#57534E] mt-0.5">
                                {{ $offer->unit_label ?: 'Unidad' }}
                                @if ($isB2B)
                                    · Stock: {{ $offer->stock_qty }}
                                @endif
                            </p>
                            <div class="mt-1.5 flex items-baseline gap-2">
                                <span class="text-sm font-display font-bold text-[#121212]">{{ number_format($offer->effectivePrice(), 2, ',', '.') }} €</span>
                                @if ($offer->promo_price && (float) $offer->promo_price < (float) $offer->price)
                                    <span class="text-xs text-[#57534E] line-through">{{ number_format((float) $offer->price, 2, ',', '.') }} €</span>
                                @endif
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="add({{ $offer->id }})"
                            :disabled="{{ $isB2B && $offer->stock_qty <= 0 ? 'true' : 'false' }}"
                            class="px-3.5 py-2 rounded-md border border-[#121212] bg-white text-xs font-semibold text-[#121212] hover:bg-[#121212] hover:text-white transition-colors duration-150 shrink-0 disabled:opacity-40"
                        >
                            Añadir
                        </button>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Filtros por categoría --}}
    <div class="flex flex-wrap gap-2 mb-6">
        <button
            type="button"
            @click="selectedCategory = 'all'"
            class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors duration-150"
            :class="selectedCategory === 'all' ? 'border-[#121212] bg-[#121212] text-white' : 'border-[#E5E5E0] bg-white text-[#57534E] hover:text-[#121212]'"
        >
            Todo el catálogo
        </button>
        @foreach ($categories as $category)
            <button
                type="button"
                @click="selectedCategory = {{ $category->id }}"
                class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors duration-150"
                :class="selectedCategory === {{ $category->id }} ? 'border-[#121212] bg-[#121212] text-white' : 'border-[#E5E5E0] bg-white text-[#57534E] hover:text-[#121212]'"
            >
                {{ $category->name }}
            </button>
        @endforeach
    </div>

    {{-- Listado de productos --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-10">
        @forelse ($products as $product)
            <article
                class="editorial-card p-4 flex flex-col justify-between gap-4"
                x-show="selectedCategory === 'all' || selectedCategory === {{ $product->category_id }}"
            >
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] uppercase tracking-wider text-[#57534E]">{{ $product->category?->name }}</p>
                            <h3 class="text-sm font-semibold text-[#121212] mt-0.5">{{ $product->name }}</h3>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-sm font-display font-bold text-[#121212]">{{ number_format($product->effectivePrice(), 2, ',', '.') }} €</span>
                            @if ($product->promo_price && (float) $product->promo_price < (float) $product->price)
                                <span class="block text-[11px] text-[#57534E] line-through">{{ number_format((float) $product->price, 2, ',', '.') }} €</span>
                            @endif
                        </div>
                    </div>
                    @if ($product->description)
                        <p class="mt-2 text-xs text-[#57534E] leading-relaxed">{{ $product->description }}</p>
                    @endif
                </div>

                <div class="pt-3 border-t border-[#E5E5E0] flex items-center justify-between gap-3">
                    <div class="text-xs text-[#57534E] space-x-2">
                        @if ($product->unit_label)
                            <span>{{ $product->unit_label }}</span>
                        @endif
                        @if ($isB2B)
                            <span class="inline-flex px-2 py-0.5 rounded {{ $product->stock_qty > 5 ? 'bg-[#15803D]/10 text-[#15803D]' : ($product->stock_qty > 0 ? 'bg-[#B45309]/10 text-[#B45309]' : 'bg-[#B91C1C]/10 text-[#B91C1C]') }}">
                                {{ $product->stock_qty > 0 ? 'Stock: ' . $product->stock_qty : 'Sin stock' }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <template x-if="qty({{ $product->id }}) > 0">
                            <div class="inline-flex items-center border border-[#E5E5E0] rounded-md bg-[#F8F7F4]">
                                <button type="button" @click="decrement({{ $product->id }})" class="px-2.5 py-1.5 text-xs font-semibold text-[#121212]">-</button>
                                <span class="px-2 text-xs font-semibold text-[#121212]" x-text="qty({{ $product->id }})"></span>
                                <button type="button" @click="add({{ $product->id }})" class="px-2.5 py-1.5 text-xs font-semibold text-[#121212]">+</button>
                            </div>
                        </template>
                        <template x-if="qty({{ $product->id }}) === 0">
                            <button
                                type="button"
                                @click="add({{ $product->id }})"
                                :disabled="{{ $isB2B && $product->stock_qty <= 0 ? 'true' : 'false' }}"
                                class="px-3.5 py-1.5 rounded-md border border-[#E5E5E0] bg-white text-xs font-semibold text-[#121212] hover:border-[#121212] transition-colors duration-150 disabled:opacity-40"
                            >
                                Añadir
                            </button>
                        </template>
                    </div>
                </div>
            </article>
        @empty
            <p class="text-sm text-[#57534E] col-span-2">No hay productos publicados actualmente.</p>
        @endforelse
    </div>

    {{-- Formulario de pedido (Carrito) --}}
    <section id="checkout-pedido" class="editorial-card p-5 sm:p-6">
        <div class="flex items-baseline justify-between mb-5 pb-3 border-b border-[#E5E5E0]">
            <h3 class="text-base font-display font-bold text-[#121212]">Resumen y envío del pedido</h3>
            <span class="text-sm font-display font-bold text-[#121212]" x-text="totalFormatted + ' €'"></span>
        </div>

        <form method="POST" action="{{ $storeRoute }}" class="space-y-5">
            @csrf

            <template x-for="(item, idx) in cartItems" :key="item.id">
                <div>
                    <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.id">
                    <input type="hidden" :name="`items[${idx}][quantity]`" :value="item.quantity">
                </div>
            </template>

            <div x-show="cartItems.length === 0" class="rounded-md border border-dashed border-[#E5E5E0] px-4 py-3 text-sm text-[#57534E]">
                Tu carrito está vacío. Añade uno o varios productos del catálogo superior.
            </div>

            <ul x-show="cartItems.length > 0" class="divide-y divide-[#E5E5E0] text-sm">
                <template x-for="item in cartItems" :key="item.id">
                    <li class="py-2.5 flex items-center justify-between gap-4">
                        <span class="text-[#121212]"><strong x-text="item.quantity + 'x'"></strong> <span x-text="item.name"></span></span>
                        <span class="font-semibold text-[#121212] shrink-0" x-text="(item.price * item.quantity).toFixed(2).replace('.', ',') + ' €'"></span>
                    </li>
                </template>
            </ul>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label for="customer_name" class="block text-xs font-medium text-[#121212] mb-1.5">{{ $isB2B ? 'Nombre o empresa' : 'Nombre completo' }}</label>
                    <input id="customer_name" name="customer_name" type="text" required value="{{ old('customer_name') }}" placeholder="{{ $isB2B ? 'Ej. Cafetería Es Born' : 'Ej. Camilo Rojas' }}" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div>
                    <label for="customer_phone" class="block text-xs font-medium text-[#121212] mb-1.5">Teléfono / WhatsApp</label>
                    <input id="customer_phone" name="customer_phone" type="tel" required value="{{ old('customer_phone') }}" placeholder="Ej. 600 123 456" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div>
                    <label for="delivery_zone" class="block text-xs font-medium text-[#121212] mb-1.5">Dirección / Zona en Mallorca</label>
                    <input id="delivery_zone" name="delivery_zone" type="text" required value="{{ old('delivery_zone') }}" placeholder="Ej. Palma · Pere Garau, Calle Aragón 42" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div>
                    <label for="delivery_slot" class="block text-xs font-medium text-[#121212] mb-1.5">Franja de reparto</label>
                    <select id="delivery_slot" name="delivery_slot" required class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                        @foreach ($deliverySlots as $slot)
                            <option value="{{ $slot }}" {{ old('delivery_slot') === $slot ? 'selected' : '' }}>{{ $slot }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="notes" class="block text-xs font-medium text-[#121212] mb-1.5">Observaciones de entrega (opcional)</label>
                    <textarea id="notes" name="notes" rows="2" placeholder="Timbre, horario de recepción o preferencia de pago" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="pt-4 border-t border-[#E5E5E0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <span class="text-xs text-[#57534E]">Sin registro previo. Al confirmar obtendrás enlace directo de WhatsApp.</span>
                <button
                    type="submit"
                    :disabled="cartItems.length === 0"
                    class="btn-brand px-6 py-3 rounded-md text-sm font-semibold disabled:opacity-40 disabled:cursor-not-allowed"
                >
                    Confirmar pedido (<span x-text="totalFormatted"></span> €)
                </button>
            </div>
        </form>
    </section>

    {{-- Barra móvil fija --}}
    <div x-show="cartItems.length > 0" class="sm:hidden fixed inset-x-0 bottom-0 z-30 bg-white border-t border-[#E5E5E0] px-4 py-3">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold text-[#121212]" x-text="totalUnits + ' artículo(s)'"></p>
                <p class="text-xs text-[#57534E]" x-text="'Total: ' + totalFormatted + ' €'"></p>
            </div>
            <a href="#checkout-pedido" class="btn-brand px-5 py-2.5 rounded-md text-xs font-semibold">
                Finalizar pedido
            </a>
        </div>
    </div>
</div>

<script>
function catalogCart(config) {
    return {
        products: config.products,
        selectedCategory: 'all',
        cart: {},

        qty(id) {
            return this.cart[id] || 0;
        },
        add(id) {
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
        get totalFormatted() {
            const total = this.cartItems.reduce((sum, i) => sum + (i.price * i.quantity), 0);
            return total.toFixed(2).replace('.', ',');
        },
    };
}
</script>
@endsection
