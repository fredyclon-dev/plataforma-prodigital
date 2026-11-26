@extends('layouts.editorial', ['brandColor' => $tenant->brand_color ?: '#1B4332'])

@section('title', 'Reservas no disponibles · ' . $tenant->name)

@section('header')
    <header class="border-b border-[#E5E5E0] bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-5">
            <span class="text-lg font-display font-bold text-[#121212]">{{ $tenant->name }}</span>
        </div>
    </header>
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <div class="editorial-card p-6 sm:p-8">
        <div class="inline-flex items-center rounded-md bg-[#B45309]/10 text-[#B45309] px-3 py-1 text-xs font-semibold mb-4">
            Agenda temporalmente inactiva
        </div>
        <h1 class="text-2xl font-display font-bold text-[#121212]">
            Las reservas online no están disponibles en este momento
        </h1>
        <p class="mt-3 text-sm text-[#57534E] leading-relaxed">
            La agenda digital de {{ $tenant->name }} se encuentra temporalmente pausada o pendiente de activación.
            @if ($tenant->phone)
                Puedes contactar directamente en el teléfono <strong class="text-[#121212]">{{ $tenant->phone }}</strong>.
            @endif
        </p>
    </div>
</div>
@endsection
