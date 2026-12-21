<?php

namespace App\Http\Controllers;

use App\Models\CatalogCategory;
use App\Models\CatalogOrder;
use App\Models\CatalogOrderItem;
use App\Models\CatalogProduct;
use App\Models\CatalogSetting;
use App\Models\Customer;
use App\Models\Module;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicCatalogController extends Controller
{
    public function show(Tenant $tenant, string $moduleKey): View
    {
        if (! $this->isAvailable($tenant, $moduleKey)) {
            return view('public.booking-unavailable', ['tenant' => $tenant]);
        }

        $categories = CatalogCategory::where('module_key', $moduleKey)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $products = CatalogProduct::with('category')
            ->where('module_key', $moduleKey)
            ->where('is_active', true)
            ->orderByDesc('is_weekly_offer')
            ->orderBy('name')
            ->get();

        $weeklyOffers = $products->where('is_weekly_offer', true)->values();

        $settings = CatalogSetting::forModule($moduleKey);
        $deliverySlots = $settings->allowedSlots();

        $isB2B = $moduleKey === Module::KEY_DISTRIBUIDORA;

        $galleryImages = collect($tenant->gallery_images ?? [])
            ->filter(fn ($path) => is_string($path) && trim($path) !== '')
            ->values()
            ->all();

        $whatsappUrl = $tenant->whatsappUrl(
            $isB2B
                ? sprintf('Hola %s, quiero consultar disponibilidad de stock o tramitar un pedido de reparto 24h.', $tenant->name)
                : sprintf('Hola %s, quiero consultar disponibilidad de productos o hacer un pedido.', $tenant->name)
        );

        return view('public.catalog', [
            'tenant' => $tenant,
            'moduleKey' => $moduleKey,
            'isB2B' => $isB2B,
            'categories' => $categories,
            'products' => $products,
            'weeklyOffers' => $weeklyOffers,
            'catalogSettings' => $settings,
            'deliverySlots' => $deliverySlots,
            'galleryImages' => $galleryImages,
            'whatsappUrl' => $whatsappUrl,
            'storeRoute' => $isB2B
                ? route('public.distribuidora.store', ['tenant' => $tenant->slug])
                : route('public.latinos.store', ['tenant' => $tenant->slug]),
        ]);
    }

    public function store(Request $request, Tenant $tenant, string $moduleKey): RedirectResponse
    {
        if (! $this->isAvailable($tenant, $moduleKey)) {
            abort(403, 'El catálogo no está disponible actualmente para este negocio.');
        }

        $settings = CatalogSetting::forModule($moduleKey);
        $allowedSlots = $settings->allowedSlots();

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_phone' => ['required', 'string', 'min:7', 'max:32'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'delivery_zone' => ['required', 'string', 'min:2', 'max:120'],
            'delivery_slot' => ['required', 'string', 'max:80', Rule::in($allowedSlots)],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'items.required' => 'Añade al menos un producto al pedido.',
            'items.*.quantity.min' => 'La cantidad de cada producto debe ser al menos 1.',
            'customer_name.required' => 'Indica tu nombre o razón social.',
            'customer_phone.required' => 'Indica un teléfono de contacto.',
            'delivery_zone.required' => 'Indica la dirección o zona de entrega.',
            'delivery_slot.in' => 'La franja seleccionada no está disponible en esta tienda.',
        ]);

        // Strict tenant & module scoping: cross-tenant products cannot be resolved.
        $productIds = collect($validated['items'])->pluck('product_id')->unique()->all();
        $products = CatalogProduct::where('module_key', $moduleKey)
            ->where('is_active', true)
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        if ($products->count() !== count($productIds)) {
            return back()
                ->withInput()
                ->withErrors(['items' => 'Alguno de los productos seleccionados no pertenece a este catálogo o no está disponible.']);
        }

        foreach ($validated['items'] as $row) {
            /** @var CatalogProduct $product */
            $product = $products->get((int) $row['product_id']);
            if ($product->stock_qty <= 0) {
                return back()
                    ->withInput()
                    ->withErrors(['items' => sprintf('El producto "%s" no tiene stock disponible en este momento.', $product->name)]);
            }
        }

        $order = DB::transaction(function () use ($validated, $products, $moduleKey): CatalogOrder {
            $email = ! empty($validated['customer_email']) ? trim((string) $validated['customer_email']) : null;
            $notes = ! empty($validated['notes']) ? trim((string) $validated['notes']) : null;

            $customer = Customer::firstOrCreate(
                ['phone' => trim($validated['customer_phone'])],
                [
                    'name' => trim($validated['customer_name']),
                    'email' => $email,
                ]
            );

            if ($customer->name !== trim($validated['customer_name'])) {
                $customer->update([
                    'name' => trim($validated['customer_name']),
                    'email' => $email ?? $customer->email,
                ]);
            }

            $lines = [];
            $subtotal = 0.0;

            foreach ($validated['items'] as $row) {
                /** @var CatalogProduct $product */
                $product = $products->get((int) $row['product_id']);
                $qty = (int) $row['quantity'];
                $unitPrice = $product->effectivePrice();
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $lines[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);

            $order = CatalogOrder::create([
                'module_key' => $moduleKey,
                'customer_id' => $customer->getKey(),
                'delivery_zone' => trim($validated['delivery_zone']),
                'delivery_slot' => trim($validated['delivery_slot']),
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'status' => CatalogOrder::STATUS_PENDING,
                'notes' => $notes,
            ]);

            foreach ($lines as $line) {
                CatalogOrderItem::create([
                    'order_id' => $order->getKey(),
                    'product_id' => $line['product']->getKey(),
                    'product_name' => $line['product']->name,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'line_total' => $line['line_total'],
                ]);

                if ($line['product']->stock_qty > 0) {
                    $line['product']->decrement('stock_qty', min($line['product']->stock_qty, $line['quantity']));
                }
            }

            return $order;
        });

        $confirmRoute = $moduleKey === Module::KEY_DISTRIBUIDORA
            ? 'public.distribuidora.confirmation'
            : 'public.latinos.confirmation';

        return redirect()->route($confirmRoute, [
            'tenant' => $tenant->slug,
            'orderCode' => $order->order_code,
        ]);
    }

    public function confirmation(Tenant $tenant, string $orderCode, string $moduleKey): View
    {
        $order = CatalogOrder::with(['items', 'customer'])
            ->where('module_key', $moduleKey)
            ->where('order_code', $orderCode)
            ->firstOrFail();

        $whatsappUrl = $this->buildWhatsappUrl($tenant, $order);

        $isB2B = $moduleKey === Module::KEY_DISTRIBUIDORA;

        return view('public.catalog-confirmation', [
            'tenant' => $tenant,
            'order' => $order,
            'moduleKey' => $moduleKey,
            'isB2B' => $isB2B,
            'whatsappUrl' => $whatsappUrl,
            'backUrl' => $isB2B
                ? route('public.distribuidora.show', ['tenant' => $tenant->slug])
                : route('public.latinos.show', ['tenant' => $tenant->slug]),
        ]);
    }

    protected function isAvailable(Tenant $tenant, string $moduleKey): bool
    {
        return $tenant->isActive() && $tenant->hasActiveModule($moduleKey);
    }

    protected function buildWhatsappUrl(Tenant $tenant, CatalogOrder $order): string
    {
        $rawPhone = $tenant->whatsapp_phone ?: $tenant->phone;
        $digits = preg_replace('/\D+/', '', (string) ($rawPhone ?? ''));
        if ($digits !== '' && strlen($digits) === 9) {
            $digits = '34'.$digits;
        }

        $itemsList = $order->items
            ->map(fn (CatalogOrderItem $item): string => sprintf('- %dx %s (%s EUR)', $item->quantity, $item->product_name, number_format((float) $item->line_total, 2, ',', '.')))
            ->implode("\n");

        $message = sprintf(
            "Hola %s, confirmo mi pedido %s:\n%s\nTotal: %s EUR\nZona: %s (%s)\nCliente: %s",
            $tenant->name,
            $order->order_code,
            $itemsList,
            number_format((float) $order->total, 2, ',', '.'),
            $order->delivery_zone,
            $order->delivery_slot,
            $order->customer->name
        );

        $base = $digits !== '' ? "https://wa.me/{$digits}" : 'https://wa.me/';

        return $base.'?text='.rawurlencode($message);
    }
}
