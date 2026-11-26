@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', 'Firma electrónica · ' . $tenant->name)

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
            <span class="font-display font-bold text-lg text-[#121212]">ProDigital</span>
            <span class="text-xs text-[#57534E]">{{ $tenant->name }} · {{ $tenant->nif }}</span>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
    <ol class="flex items-center gap-6 text-xs font-medium text-[#57534E] mb-8 border-b border-[#E5E5E0] pb-4">
        <li class="text-[#15803D]">01. Datos y módulo</li>
        <li class="text-[#121212] font-semibold">02. Firma eIDAS</li>
        <li>03. Activación SEPA / Tarjeta</li>
    </ol>

    <div class="editorial-card p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <h1 class="text-2xl font-display font-bold text-[#121212]">Contrato de prestación SaaS y RGPD</h1>
            <span class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold {{ $isSandbox ? 'bg-[#B45309]/10 text-[#B45309]' : 'bg-[#15803D]/10 text-[#15803D]' }}">
                {{ $isSandbox ? 'Yousign Modo Sandbox Local' : 'Yousign eIDAS' }}
            </span>
        </div>

        @if ($errors->any())
            <div class="mb-5 rounded-md border border-[#B91C1C]/30 bg-[#B91C1C]/10 px-4 py-3 text-sm text-[#B91C1C]">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="rounded-md border border-[#E5E5E0] bg-[#F8F7F4] p-5 text-sm text-[#121212] space-y-3 leading-relaxed">
            <p class="font-semibold">Resumen del acuerdo de servicio</p>
            <p class="text-[#57534E]">
                Entre <strong class="text-[#121212]">ProDigital Mallorca</strong> y <strong class="text-[#121212]">{{ $tenant->name }}</strong> (NIF/CIF {{ $tenant->nif }}), se suscribe el acceso a la plataforma SaaS Multi-Tenant con el módulo <strong class="text-[#121212]">{{ $module?->name ?? 'Barbería' }}</strong> por una cuota mensual de <strong class="text-[#121212]">{{ number_format((float) ($module?->monthly_price ?? 20), 2, ',', '.') }} EUR/mes</strong> (IVA no incluido).
            </p>
            <ul class="list-disc pl-5 text-xs text-[#57534E] space-y-1.5">
                <li>Aislamiento lógico estricto por identificador de cliente (RGPD UE 2016/679).</li>
                <li>ProDigital actúa como Encargado del Tratamiento de los datos de clientes finales de la agenda.</li>
                <li>Los cobros recurrentes se tramitan exclusivamente mediante Stripe (SEPA Direct Debit o tarjeta); ProDigital nunca almacena números IBAN ni datos de tarjeta en su base de datos.</li>
                <li>Referencia de expediente Yousign: <code class="text-[#121212]">{{ $contract?->external_id }}</code>.</li>
            </ul>
        </div>

        <form method="POST" action="{{ route('onboarding.contract.sign', ['tenant' => $tenant->slug]) }}" class="mt-6 space-y-5">
            @csrf

            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="accept_terms" value="1" required class="mt-0.5 rounded border-[#E5E5E0] text-[#121212] focus:ring-[#121212]">
                <span class="text-xs text-[#57534E] leading-relaxed">
                    Declaro representar legalmente a <strong class="text-[#121212]">{{ $tenant->name }}</strong> y acepto la firma electrónica del contrato de servicio y el anexo de encargo de tratamiento RGPD.
                </span>
            </label>

            <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-[#E5E5E0]">
                <span class="text-xs text-[#57534E]">Estado actual: <strong class="text-[#121212]">{{ $contract?->status ?? 'draft' }}</strong></span>
                <button type="submit" class="btn-brand px-6 py-3 rounded-md text-sm font-semibold">
                    {{ $isSandbox ? 'Firmar contrato (Sandbox Yousign)' : 'Confirmar firma y continuar' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
