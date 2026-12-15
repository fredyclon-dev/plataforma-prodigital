<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $tenant->name)</title>
    <meta name="description" content="@yield('description', 'Carta digital QR y reserva de mesa online en ' . $tenant->name)">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --brand-color: {{ $tenant->brand_color ?: '#C8A45E' }};
            --brand-ink: {{ $tenant->brandContrastColor() }};
        }
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>
<body class="min-h-screen bg-bone-50 text-charcoal-900 antialiased selection:bg-gold-300 selection:text-charcoal-950">
    <div class="min-h-screen flex flex-col">
        @yield('header')

        <main class="flex-1">
            @yield('content')
        </main>

        <footer class="border-t border-gold-500/20 bg-charcoal-950 text-bone-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-6 border-b border-white/10">
                    <div>
                        <p class="font-restaurant-editorial text-lg font-bold text-white">{{ $tenant->name }}</p>
                        @if ($tenant->address)
                            <p class="text-xs text-bone-200/75 mt-1">{{ $tenant->address }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-bone-200/70">
                        {{-- TODO: enlazar páginas legales y de cookies cuando existan en la plataforma --}}
                        <span class="cursor-not-allowed text-bone-200/50" aria-disabled="true" title="Página legal pendiente de publicación">Aviso legal (pendiente)</span>
                        <span class="cursor-not-allowed text-bone-200/50" aria-disabled="true" title="Política de privacidad pendiente de publicación">Política de privacidad (pendiente)</span>
                        <span class="cursor-not-allowed text-bone-200/50" aria-disabled="true" title="Política de cookies pendiente de publicación">Política de cookies (pendiente)</span>
                    </div>
                </div>
                <div class="pt-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-bone-200/55">
                    <p>&copy; {{ date('Y') }} {{ $tenant->name }}. Todos los derechos reservados.</p>
                    <p>Datos tratados conforme al RGPD (UE 2016/679) exclusivamente para gestionar tu reserva.</p>
                </div>
            </div>
        </footer>
    </div>
</body>
</html>
