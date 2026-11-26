@extends('layouts.editorial', ['brandColor' => '#1B4332'])

@section('title', 'Alta de negocio · ProDigital')

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
            <a href="{{ url('/') }}" class="font-display font-bold text-lg text-[#121212]">ProDigital</a>
            <a href="{{ url('/app') }}" class="text-xs font-medium text-[#57534E] hover:text-[#121212] transition-colors duration-150">Ya tengo cuenta</a>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
    {{-- Indicador de pasos editorial --}}
    <ol class="flex items-center gap-6 text-xs font-medium text-[#57534E] mb-8 border-b border-[#E5E5E0] pb-4">
        <li class="text-[#121212] font-semibold">01. Datos y módulo</li>
        <li>02. Firma eIDAS</li>
        <li>03. Activación SEPA / Tarjeta</li>
    </ol>

    <div class="mb-6">
        <h1 class="text-2xl sm:text-3xl font-display font-bold text-[#121212]">Alta de negocio</h1>
        <p class="mt-2 text-sm text-[#57534E]">
            Crea tu entorno privado en ProDigital. Tu web pública de reservas quedará activa tras la firma del contrato y la autorización de cobro.
        </p>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-[#B91C1C]/30 bg-[#B91C1C]/10 px-4 py-3 text-sm text-[#B91C1C]">
            <p class="font-semibold mb-1">Corrige los siguientes campos</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('onboarding.store') }}" class="space-y-6">
        @csrf

        <section class="editorial-card p-5 sm:p-6">
            <h2 class="text-base font-display font-semibold text-[#121212] mb-4">1. Módulo contratado</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($modules as $module)
                    <label class="block cursor-pointer">
                        <input
                            type="radio"
                            name="module_key"
                            value="{{ $module->key }}"
                            class="peer sr-only"
                            {{ old('module_key', $selectedModuleKey ?? $modules->first()?->key) === $module->key ? 'checked' : '' }}
                        >
                        <div class="p-4 rounded-md border border-[#E5E5E0] peer-checked:border-[#121212] peer-checked:bg-[#F8F7F4] transition-colors duration-150">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-sm font-semibold text-[#121212]">{{ $module->name }}</span>
                                <span class="text-sm font-display font-bold text-[#121212]">{{ number_format((float) $module->monthly_price, 2, ',', '.') }} €/mes</span>
                            </div>
                            <p class="mt-1 text-xs text-[#57534E]">Clave: {{ $module->key }} · Sin permanencia</p>
                        </div>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="editorial-card p-5 sm:p-6">
            <h2 class="text-base font-display font-semibold text-[#121212] mb-4">2. Datos fiscales y marca</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="business_name" class="block text-xs font-medium text-[#121212] mb-1.5">Nombre comercial</label>
                    <input id="business_name" name="business_name" type="text" required value="{{ old('business_name') }}" placeholder="Ej. Barbería Palma Centro" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div>
                    <label for="nif" class="block text-xs font-medium text-[#121212] mb-1.5">NIF / CIF</label>
                    <input id="nif" name="nif" type="text" required value="{{ old('nif') }}" placeholder="Ej. B16501234" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] uppercase focus:border-[#121212] focus:outline-none">
                </div>
                <div>
                    <label for="phone" class="block text-xs font-medium text-[#121212] mb-1.5">Teléfono del negocio</label>
                    <input id="phone" name="phone" type="tel" required value="{{ old('phone') }}" placeholder="Ej. 971 200 300" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div>
                    <label for="brand_color" class="block text-xs font-medium text-[#121212] mb-1.5">Color de acento</label>
                    <div class="flex items-center gap-2.5">
                        <input id="brand_color" name="brand_color" type="color" value="{{ old('brand_color', '#1B4332') }}" class="h-10 w-14 rounded-md border border-[#E5E5E0] bg-white p-1 cursor-pointer">
                        <span class="text-xs text-[#57534E]">Se aplicará en botones y marca de tu web <code class="text-[11px]">/b/slug</code>.</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="editorial-card p-5 sm:p-6">
            <h2 class="text-base font-display font-semibold text-[#121212] mb-4">3. Cuenta de propietario</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="owner_name" class="block text-xs font-medium text-[#121212] mb-1.5">Nombre y apellidos</label>
                    <input id="owner_name" name="owner_name" type="text" required value="{{ old('owner_name') }}" placeholder="Ej. Pere Obrador" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div>
                    <label for="email" class="block text-xs font-medium text-[#121212] mb-1.5">Correo electrónico</label>
                    <input id="email" name="email" type="email" required value="{{ old('email') }}" placeholder="contacto@tunegocio.es" class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div>
                    <label for="password" class="block text-xs font-medium text-[#121212] mb-1.5">Contraseña (mín. 8 caracteres)</label>
                    <input id="password" name="password" type="password" required class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-medium text-[#121212] mb-1.5">Confirmar contraseña</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none">
                </div>
            </div>

            <div class="mt-6 pt-5 border-t border-[#E5E5E0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <p class="text-xs text-[#57534E]">Siguiente paso: revisión y firma electrónica del contrato de servicio.</p>
                <button type="submit" class="btn-brand px-6 py-3 rounded-md text-sm font-semibold">
                    Continuar a firma de contrato
                </button>
            </div>
        </section>
    </form>
</div>
@endsection
