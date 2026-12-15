@extends('layouts.editorial', ['brandColor' => '#1B4332'])

@section('title', 'ProDigital · Plataforma SaaS de Reservas para Negocios Locales')

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="font-display font-bold text-lg text-[#121212] tracking-tight">
                ProDigital
            </a>
            <nav class="flex items-center gap-4 text-sm">
                <a href="{{ url('/ventas') }}" class="text-[#57534E] hover:text-[#121212] transition-colors duration-150">Comercial</a>
                <a href="{{ url('/app') }}" class="text-[#57534E] hover:text-[#121212] transition-colors duration-150">Acceso negocios</a>
                <a href="{{ url('/admin') }}" class="text-[#57534E] hover:text-[#121212] transition-colors duration-150">SuperAdmin</a>
                <a href="{{ route('onboarding.create') }}" class="btn-brand px-4 py-2 rounded-md text-xs sm:text-sm font-semibold">Alta de negocio</a>
            </nav>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
    <div class="max-w-2xl text-left">
        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#57534E] mb-3">
            Mallorca · Infraestructura Multi-Tenant
        </p>
        <h1 class="text-3xl sm:text-5xl font-display font-bold text-[#121212] leading-[1.1]">
            Agenda online y gestión de clientes para tu barbería, con marca propia.
        </h1>
        <p class="mt-5 text-base text-[#57534E] leading-relaxed">
            Activa tu web de reservas directa en minutos. Firma electrónica eIDAS, cobro domiciliado SEPA mediante Stripe y aislamiento total de datos por negocio.
        </p>
        <div class="mt-8 flex flex-wrap items-center gap-3">
            <a href="{{ route('onboarding.create') }}" class="btn-brand px-6 py-3 rounded-md text-sm font-semibold">
                Registrar mi negocio
            </a>
            <a href="{{ url('/app') }}" class="px-6 py-3 rounded-md border border-[#E5E5E0] bg-white text-sm font-semibold text-[#121212] hover:border-[#121212] transition-colors duration-150">
                Entrar al panel /app
            </a>
        </div>
    </div>

    <div class="mt-14 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="editorial-card p-5">
            <p class="text-xs font-semibold uppercase tracking-[0.1em] text-[#57534E]">01 · Web pública</p>
            <h2 class="mt-2 text-base font-display font-semibold text-[#121212]">Reservas en menos de 4 toques</h2>
            <p class="mt-1.5 text-sm text-[#57534E]">Dirección propia <code class="text-xs bg-[#F8F7F4] px-1.5 py-0.5 rounded border border-[#E5E5E0]">/b/tu-negocio</code> con tu logotipo, color de marca y control antisolapamiento.</p>
        </div>
        <div class="editorial-card p-5">
            <p class="text-xs font-semibold uppercase tracking-[0.1em] text-[#57534E]">02 · Panel de control</p>
            <h2 class="mt-2 text-base font-display font-semibold text-[#121212]">Aislamiento estricto por negocio</h2>
            <p class="mt-1.5 text-sm text-[#57534E]">Cada negocio opera únicamente sobre sus servicios, barberos, clientes y agenda en el panel <code class="text-xs bg-[#F8F7F4] px-1.5 py-0.5 rounded border border-[#E5E5E0]">/app</code>.</p>
        </div>
        <div class="editorial-card p-5">
            <p class="text-xs font-semibold uppercase tracking-[0.1em] text-[#57534E]">03 · Contratación</p>
            <h2 class="mt-2 text-base font-display font-semibold text-[#121212]">Firma eIDAS y cobro SEPA</h2>
            <p class="mt-1.5 text-sm text-[#57534E]">Contrato digital integrado con Yousign y suscripción automatizada vía Stripe sin almacenar datos bancarios.</p>
        </div>
    </div>

    @if (isset($demoTenants) && $demoTenants->isNotEmpty())
        <div class="mt-12 border-t border-[#E5E5E0] pt-8">
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#57534E] mb-4">Negocios activos en entorno local</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ($demoTenants as $demoTenant)
                    <a href="{{ $demoTenant->primaryPublicUrl() }}" class="editorial-card p-5 flex items-center justify-between gap-4 hover:border-[#121212] transition-colors duration-150">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($demoTenant->hero_image_path)
                                <img src="{{ asset('storage/' . $demoTenant->hero_image_path) }}" alt="" loading="lazy" class="w-20 h-12 object-cover rounded-md shrink-0 border border-[#E5E5E0]">
                            @else
                                <span class="w-3 h-3 rounded-sm shrink-0" style="background-color: {{ $demoTenant->brand_color }};"></span>
                            @endif
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[#121212] truncate">{{ $demoTenant->name }}</p>
                                <p class="text-xs text-[#57534E]">{{ parse_url($demoTenant->primaryPublicUrl(), PHP_URL_PATH) }}{{ $demoTenant->is_demo ? ' · Demo' : '' }}</p>
                            </div>
                        </div>
                        <span class="text-xs font-semibold text-[#121212] shrink-0">Abrir web</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
