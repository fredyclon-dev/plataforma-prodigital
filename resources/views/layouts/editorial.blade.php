<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'ProDigital'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --brand-color: {{ $brandColor ?? '#1B4332' }};
        }
    </style>
</head>
<body class="min-h-screen bg-[#F8F7F4] text-[#121212] antialiased selection:bg-[#121212] selection:text-white">
    <div class="min-h-screen flex flex-col">
        @yield('header')

        <main class="flex-1">
            @yield('content')
        </main>

        <footer class="border-t border-[#E5E5E0] bg-white">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-[#57534E]">
                <p>@yield('footer_left', 'ProDigital Mallorca · Plataforma de gestión y reservas')</p>
                <p>Datos tratados conforme al RGPD (UE 2016/679)</p>
            </div>
        </footer>
    </div>
</body>
</html>
