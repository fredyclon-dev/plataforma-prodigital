<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Module;
use App\Models\PortfolioProject;
use App\Models\QuoteRequest;
use App\Models\ServicePackage;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicQuoteController extends Controller
{
    public function show(Tenant $tenant, string $moduleKey): View
    {
        if (! $this->isAvailable($tenant, $moduleKey)) {
            return view('public.booking-unavailable', ['tenant' => $tenant]);
        }

        $packages = ServicePackage::where('module_key', $moduleKey)
            ->where('is_active', true)
            ->orderBy('base_price')
            ->get();

        $projects = PortfolioProject::where('module_key', $moduleKey)
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->get();

        $isLimpieza = $moduleKey === Module::KEY_LIMPIEZA;

        $galleryImages = collect($tenant->gallery_images ?? [])
            ->filter(fn ($path) => is_string($path) && trim($path) !== '')
            ->values()
            ->all();

        $whatsappUrl = $tenant->whatsappUrl(
            $isLimpieza
                ? sprintf('Hola %s, quiero consultar disponibilidad y presupuesto para un servicio de limpieza.', $tenant->name)
                : sprintf('Hola %s, quiero solicitar información y agendar visita técnica para un proyecto de reforma.', $tenant->name)
        );

        return view('public.quotes', [
            'tenant' => $tenant,
            'moduleKey' => $moduleKey,
            'isLimpieza' => $isLimpieza,
            'packages' => $packages,
            'projects' => $projects,
            'galleryImages' => $galleryImages,
            'whatsappUrl' => $whatsappUrl,
            'storeRoute' => $isLimpieza
                ? route('public.limpieza.store', ['tenant' => $tenant->slug])
                : route('public.reformas.store', ['tenant' => $tenant->slug]),
        ]);
    }

    public function store(Request $request, Tenant $tenant, string $moduleKey): RedirectResponse
    {
        if (! $this->isAvailable($tenant, $moduleKey)) {
            abort(403, 'Las solicitudes de presupuesto no están activas para este negocio.');
        }

        $validated = $request->validate([
            'package_id' => ['nullable', 'integer'],
            'service_type' => ['required', 'string', 'min:2', 'max:120'],
            'estimated_area_or_hours' => ['required', 'numeric', 'min:1', 'max:5000'],
            'location_zone' => ['required', 'string', 'min:2', 'max:120'],
            'preferred_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_phone' => ['required', 'string', 'min:7', 'max:32'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'details' => ['nullable', 'string', 'max:1000'],
        ], [
            'service_type.required' => 'Selecciona o indica el tipo de servicio.',
            'estimated_area_or_hours.required' => 'Indica los metros cuadrados o las horas estimadas.',
            'location_zone.required' => 'Indica el municipio o zona en Mallorca.',
            'customer_name.required' => 'Indica tu nombre completo.',
            'customer_phone.required' => 'Indica un teléfono de contacto.',
        ]);

        $package = null;
        if (! empty($validated['package_id'])) {
            $package = ServicePackage::where('module_key', $moduleKey)
                ->where('is_active', true)
                ->find($validated['package_id']);

            if (! $package) {
                return back()
                    ->withInput()
                    ->withErrors(['package_id' => 'La tarifa seleccionada no pertenece a este negocio.']);
            }
        }

        $estimatedBudget = null;
        if ($package) {
            $estimatedBudget = $package->estimateTotal((float) $validated['estimated_area_or_hours']);
        }

        $quote = DB::transaction(function () use ($validated, $moduleKey, $estimatedBudget): QuoteRequest {
            $email = ! empty($validated['customer_email']) ? trim((string) $validated['customer_email']) : null;
            $details = ! empty($validated['details']) ? trim((string) $validated['details']) : null;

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

            return QuoteRequest::create([
                'module_key' => $moduleKey,
                'customer_id' => $customer->getKey(),
                'service_type' => trim($validated['service_type']),
                'estimated_area_or_hours' => $validated['estimated_area_or_hours'],
                'location_zone' => trim($validated['location_zone']),
                'preferred_date' => $validated['preferred_date'] ?? null,
                'estimated_budget' => $estimatedBudget,
                'status' => QuoteRequest::STATUS_NEW,
                'details' => $details,
            ]);
        });

        $confirmRoute = $moduleKey === Module::KEY_LIMPIEZA
            ? 'public.limpieza.confirmation'
            : 'public.reformas.confirmation';

        return redirect()->route($confirmRoute, [
            'tenant' => $tenant->slug,
            'quoteCode' => $quote->quote_code,
        ]);
    }

    public function confirmation(Tenant $tenant, string $quoteCode, string $moduleKey): View
    {
        $quote = QuoteRequest::with('customer')
            ->where('module_key', $moduleKey)
            ->where('quote_code', $quoteCode)
            ->firstOrFail();

        return view('public.quotes-confirmation', [
            'tenant' => $tenant,
            'quote' => $quote,
            'moduleKey' => $moduleKey,
            'isLimpieza' => $moduleKey === Module::KEY_LIMPIEZA,
            'whatsappUrl' => $this->buildWhatsappUrl($tenant, $quote, $moduleKey),
            'backUrl' => $moduleKey === Module::KEY_LIMPIEZA
                ? route('public.limpieza.show', ['tenant' => $tenant->slug])
                : route('public.reformas.show', ['tenant' => $tenant->slug]),
        ]);
    }

    protected function isAvailable(Tenant $tenant, string $moduleKey): bool
    {
        return $tenant->isActive() && $tenant->hasActiveModule($moduleKey);
    }

    protected function buildWhatsappUrl(Tenant $tenant, QuoteRequest $quote, string $moduleKey): string
    {
        $rawPhone = $tenant->whatsapp_phone ?: $tenant->phone;
        $digits = preg_replace('/\D+/', '', (string) ($rawPhone ?? ''));
        if ($digits !== '' && strlen($digits) === 9) {
            $digits = '34'.$digits;
        }

        $unitLabel = $moduleKey === Module::KEY_LIMPIEZA ? 'horas/viviendas' : 'm2/unidades';
        $budgetLine = $quote->estimated_budget
            ? "\nEstimación orientativa: ".number_format((float) $quote->estimated_budget, 2, ',', '.').' EUR'
            : '';
        $dateLine = $quote->preferred_date
            ? "\nFecha deseada: ".$quote->preferred_date->format('d/m/Y')
            : '';

        $message = sprintf(
            "Hola %s, he solicitado presupuesto (%s).\nServicio: %s\nCantidad: %s %s\nZona: %s%s%s\nCliente: %s",
            $tenant->name,
            $quote->quote_code,
            $quote->service_type,
            rtrim(rtrim((string) $quote->estimated_area_or_hours, '0'), '.'),
            $unitLabel,
            $quote->location_zone,
            $dateLine,
            $budgetLine,
            $quote->customer->name
        );

        $base = $digits !== '' ? "https://wa.me/{$digits}" : 'https://wa.me/';

        return $base.'?text='.rawurlencode($message);
    }
}
