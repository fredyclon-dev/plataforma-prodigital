@extends('layouts.editorial', ['brandColor' => '#1B4332'])

@section('title', 'Acceso Comercial · ProDigital')

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
            <a href="{{ url('/') }}" class="font-display font-bold text-lg text-[#121212]">ProDigital</a>
            <span class="text-xs font-medium text-[#57534E]">Área Comercial · Mallorca</span>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 py-14">
    <div class="editorial-card p-6 sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#57534E] mb-2">Catálogo Interactivo</p>
        <h1 class="text-2xl font-display font-bold text-[#121212]">Acceso equipo de ventas</h1>
        <p class="mt-2 text-sm text-[#57534E]">
            Inicia sesión con tu cuenta comercial para abrir la revista interactiva de demos y altas rápidas.
        </p>

        @if ($errors->any())
            <div class="mt-5 rounded-md border border-[#B91C1C]/30 bg-[#B91C1C]/10 px-4 py-3 text-sm text-[#B91C1C]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('sales.login.submit') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-medium text-[#121212] mb-1.5">Correo corporativo</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    required
                    autofocus
                    value="{{ old('email') }}"
                    placeholder="comercial@prodigitalmallorca.com"
                    class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none"
                >
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-[#121212] mb-1.5">Contraseña</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    class="w-full rounded-md border border-[#E5E5E0] bg-white px-3.5 py-2.5 text-sm text-[#121212] focus:border-[#121212] focus:outline-none"
                >
            </div>

            <label class="flex items-center gap-2 cursor-pointer pt-1">
                <input type="checkbox" name="remember" value="1" class="rounded border-[#E5E5E0] text-[#121212]">
                <span class="text-xs text-[#57534E]">Mantener sesión iniciada en este dispositivo</span>
            </label>

            <button type="submit" class="btn-brand w-full py-3 rounded-md text-sm font-semibold mt-2">
                Entrar al catálogo comercial
            </button>
        </form>
    </div>
</div>
@endsection
