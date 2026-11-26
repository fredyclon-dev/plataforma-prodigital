@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', ($isLimpieza ? 'Calculadora de limpieza · ' : 'Presupuesto de reforma · ') . $tenant->name)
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
                        {{ $isLimpieza ? 'Limpieza profesional en Mallorca · Presupuesto orientativo al momento' : 'Reformas y suelos especiales en Mallorca · Estimador y proyectos' }}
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
    $packagesPayload = $packages->map(fn ($p) => [
        'id' => $p->id,
        'name' => $p->name,
        'unit_type' => $p->unit_type,
        'unit_label' => \App\Models\ServicePackage::UNIT_TYPES[$p->unit_type] ?? $p->unit_type,
        'base_price' => (float) $p->base_price,
        'description' => $p->description,
    ])->values();
@endphp

<div
    class="max-w-4xl mx-auto px-4 sm:px-6 py-8 pb-14 space-y-8"
    x-data="quoteEstimator({
        packages: @js($packagesPayload),
        initialPackageId: @js(old('package_id') ? (int) old('package_id') : ($packages->first()?->id)),
        initialQty: @js((float) old('estimated_area_or_hours', $isLimpieza ? 3 : 20)),
    })"
>
    <div class="text-left">
        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#57534E] mb-2">
            {{ $isLimpieza ? 'Hogar · Fin de obra · Alquiler turístico' : 'Obra ejecutada en Mallorca' }}
        </p>
        <h2 class="text-2xl sm:text-3xl font-display font-bold text-[#121212] leading-tight">
            {{ $isLimpieza ? 'Calcula tu servicio de limpieza y solicita fecha' : 'Calcula tu estimación y solicita visita técnica' }}
        </h2>
        <p class="mt-2 text-sm text-[#57534E]">
            {{ $isLimpieza ? 'Selecciona el tipo de servicio y las horas o viviendas para obtener una referencia inmediata.' : 'Consulta proyectos recientes y solicita presupuesto detallado sin compromiso.' }}
        </p>
    </div>

    @if ($errors->any())
        <div class="rounded-md border border-[#B91C1C]/30 bg-[#B91C1C]/10 px-4 py-3 text-sm text-[#B91C1C]">
            <p class="font-semibold mb-1">Revisa los datos de tu solicitud</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Proyectos realizados (destacado en Reformas y opcional en Limpieza) --}}
    @if ($projects->isNotEmpty())
        <section>
            <h3 class="text-xs font-semibold uppercase tracking-[0.1em] text-[#57534E] mb-3">
                {{ $isLimpieza ? 'Servicios recientes en la isla' : 'Proyectos realizados' }}
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($projects as $project)
                    <article class="editorial-card p-5">
                        <div class="flex items-baseline justify-between gap-3">
                            <h4 class="text-base font-display font-bold text-[#121212]">{{ $project->title }}</h4>
                            @if ($project->completion_days)
                                <span class="text-xs font-medium text-[#57534E] shrink-0">{{ $project->completion_days }} días</span>
                            @endif
                        </div>
                        @if ($project->location)
                            <p class="text-xs font-medium text-[#57534E] mt-1">{{ $project->location }}</p>
                        @endif
                        @if ($project->summary)
                            <p class="mt-2.5 text-sm text-[#57534E] leading-relaxed">{{ $project->summary }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Estimador y Formulario de Solicitud --}}
    <form method="POST" action="{{ $storeRoute }}" class="editorial-card p-5 sm:p-6 space-y-6">
        @csrf
        <input type="hidden" name="package_id" :value="selectedPackageId ?? ''">
        <input type="hidden" name="service_type" :value="selectedPackage ? selectedPackage.name : '{{ old('service_type', $isLimpieza ? 'Limpieza general' : 'Reforma integral') }}'">

        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[#57534E] mb-3">1. Selecciona el tipo de trabajo</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($packages as $pkg)
                    <button
                        type="button"
                        @click="selectPackage({{ $pkg->id }})"
                        class="w-full text-left p-4 rounded-md border transition-colors duration-150"
                        :class="selectedPackageId === {{ $pkg->id }}
                            ? 'border-[#121212] bg-[#F8F7F4]'
                            : 'border-[#E5E5E0] bg-white hover:border-[#57534E]'"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-sm font-semibold text-[#121212]">{{ $pkg->name }}</span>
                            <span class="text-sm font-display font-bold text-[#121212] shrink-0">{{ number_format((float) $pkg->base_price, 2, ',', '.') }} €</span>
                        </div>
                        <p class="text-xs text-[#57534E] mt-1">{{ \App\Models\ServicePackage::UNIT_TYPES[$pkg->unit_type] ?? $pkg->unit_type }}</p>
                        @if ($pkg->description)
                            <p class="text-xs text-[#57534E] mt-1.5">{{ $pkg->description }}</p>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            <div>
                <label for="estimated_area_or_hours" class="block text-xs font-medium text-[#121212] mb-1.5" x-text="quantityLabel"></label>
                <input
                    id="estimated_area_or_hours"
                    name="estimated_area_or_hours"
                    type="number"
                    min="1"
                    step="1"
                    required
                    x-model.number="quantity"
                    class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none"
                >
            </div>
            <div>
                <label for="location_zone" class="block text-xs font-medium text-[#121212] mb-1.5">Municipio / Zona (Mallorca)</label>
                <input id="location_zone" name="location_zone" type="text" required value="{{ old('location_zone') }}" placeholder="Ej. Palma, Calvià, Sóller" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
            </div>
            <div>
                <label for="preferred_date" class="block text-xs font-medium text-[#121212] mb-1.5">Fecha deseada (opcional)</label>
                <input id="preferred_date" name="preferred_date" type="date" value="{{ old('preferred_date') }}" min="{{ now()->format('Y-m-d') }}" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
            </div>
        </div>

        <div class="rounded-md border border-[#E5E5E0] bg-[#F8F7F4] p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <p class="text-xs uppercase tracking-[0.08em] text-[#57534E] font-medium">Estimación orientativa</p>
                <p class="text-xs text-[#57534E] mt-0.5">Importe de referencia sujeto a confirmación técnica.</p>
            </div>
            <p class="text-2xl font-display font-bold text-[#121212]" x-text="estimatedTotalFormatted + ' €'"></p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
            <div>
                <label for="customer_name" class="block text-xs font-medium text-[#121212] mb-1.5">Nombre y apellidos</label>
                <input id="customer_name" name="customer_name" type="text" required value="{{ old('customer_name') }}" placeholder="Ej. Miquel Serra" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
            </div>
            <div>
                <label for="customer_phone" class="block text-xs font-medium text-[#121212] mb-1.5">Teléfono / WhatsApp</label>
                <input id="customer_phone" name="customer_phone" type="tel" required value="{{ old('customer_phone') }}" placeholder="Ej. 600 555 210" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
            </div>
            <div class="sm:col-span-2">
                <label for="customer_email" class="block text-xs font-medium text-[#121212] mb-1.5">Correo electrónico (opcional)</label>
                <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" placeholder="nombre@correo.com" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
            </div>
            <div class="sm:col-span-2">
                <label for="details" class="block text-xs font-medium text-[#121212] mb-1.5">Detalles del espacio o proyecto (opcional)</label>
                <textarea id="details" name="details" rows="3" placeholder="{{ $isLimpieza ? 'Número de habitaciones, baños o necesidades específicas' : 'Estado actual, materiales deseados y disponibilidad para visita' }}" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">{{ old('details') }}</textarea>
            </div>
        </div>

        <div class="pt-4 border-t border-[#E5E5E0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <span class="text-xs text-[#57534E]">Respuesta directa en menos de 24 horas laborables.</span>
            <button type="submit" class="btn-brand px-6 py-3 rounded-md text-sm font-semibold">
                Solicitar presupuesto
            </button>
        </div>
    </form>
</div>

<script>
function quoteEstimator(config) {
    return {
        packages: config.packages,
        selectedPackageId: config.initialPackageId,
        quantity: config.initialQty || 1,

        get selectedPackage() {
            return this.packages.find(p => p.id === this.selectedPackageId) || null;
        },
        selectPackage(id) {
            this.selectedPackageId = id;
        },
        get quantityLabel() {
            if (!this.selectedPackage) return 'Superficie (m²) o horas';
            if (this.selectedPackage.unit_type === 'm2') return 'Superficie estimada (m²)';
            if (this.selectedPackage.unit_type === 'hora') return 'Horas estimadas';
            if (this.selectedPackage.unit_type === 'vivienda') return 'Número de viviendas';
            return 'Unidades / estancias';
        },
        get estimatedTotalFormatted() {
            if (!this.selectedPackage) return '0,00';
            const q = Math.max(1, Number(this.quantity) || 1);
            const isMultiplier = ['m2', 'hora'].includes(this.selectedPackage.unit_type);
            const total = isMultiplier ? (this.selectedPackage.base_price * q) : this.selectedPackage.base_price;
            return total.toFixed(2).replace('.', ',');
        },
    };
}
</script>
@endsection
