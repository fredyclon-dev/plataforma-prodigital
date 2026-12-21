<x-filament-panels::page>
    @if ($bookingUrl === '')
        <x-filament::section>
            <p class="text-sm text-gray-600">
                Tu negocio todavía no tiene un módulo de reservas activo. Cuando lo tengas, aquí aparecerán el enlace, el QR y el flyer.
            </p>
        </x-filament::section>
    @else
        <style>
            #booking-qr svg, #booking-flyer svg { width: 220px; height: 220px; }
            #booking-flyer svg { width: 240px; height: 240px; }
            @media print {
                body * { visibility: hidden !important; }
                #booking-flyer, #booking-flyer * { visibility: visible !important; }
                #booking-flyer { position: absolute; left: 0; top: 0; width: 100%; }
                .fi-topbar, .fi-sidebar, .fi-header, .no-print { display: none !important; }
            }
        </style>

        <x-filament::section>
            <x-slot name="heading">Enlace público para tus redes</x-slot>
            <x-slot name="description">
                Copia este enlace en la biografía de Instagram, Facebook, Google o en tu web. Tus clientes reservan desde ahí sin registrarse.
            </x-slot>

            <div class="flex flex-col sm:flex-row gap-2" x-data="{ copied: false }">
                <input
                    type="text"
                    readonly
                    value="{{ $bookingUrl }}"
                    x-ref="bookingUrlInput"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 px-3 py-2 text-xs font-mono text-gray-800 dark:text-gray-200"
                >
                <x-filament::button
                    type="button"
                    color="primary"
                    x-on:click="
                        navigator.clipboard?.writeText($refs.bookingUrlInput.value);
                        copied = true;
                        setTimeout(() => copied = false, 2000);
                    "
                >
                    <span x-show="!copied">Copiar enlace</span>
                    <span x-show="copied" x-cloak>Copiado</span>
                </x-filament::button>
                <x-filament::button tag="a" href="{{ $bookingUrl }}" target="_blank" color="gray" outlined>
                    Abrir web de reservas
                </x-filament::button>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Código QR</x-slot>
            <x-slot name="description">
                Descárgalo en PNG para ponerlo en el local, en tarjetas o en redes.
            </x-slot>

            <div class="flex flex-col md:flex-row items-start gap-6">
                <div id="booking-qr" class="rounded-lg border border-gray-300 bg-white p-4">
                    {!! $qrSvg !!}
                </div>
                <div class="space-y-3">
                    <div class="flex flex-wrap gap-2">
                        <x-filament::button type="button" color="primary" onclick="downloadBookingQrPng()">
                            Descargar QR en PNG
                        </x-filament::button>
                        <x-filament::button type="button" color="gray" outlined wire:click="downloadSvg">
                            Descargar QR en SVG
                        </x-filament::button>
                    </div>
                    <p class="text-xs text-gray-500 break-all font-mono">{{ $bookingUrl }}</p>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Flyer publicitario</x-slot>
            <x-slot name="description">
                Plantilla lista para imprimir o guardar como PDF (desde el diálogo de impresión). Puedes usarla para publicidad en el local o en redes.
            </x-slot>

            <div class="no-print mb-4">
                <x-filament::button type="button" color="gray" onclick="window.print()">
                    Imprimir o guardar como PDF
                </x-filament::button>
            </div>

            <div id="booking-flyer" class="mx-auto max-w-md rounded-xl border border-gray-300 bg-white p-8 text-center text-gray-900">
                <p class="text-xs uppercase tracking-[0.25em] text-gray-500">Reserva online</p>
                <p class="mt-2 text-3xl font-bold leading-tight">{{ $tenantName }}</p>
                <p class="mt-3 text-base">Reserva tu cita en un minuto, desde el móvil y sin registrarte.</p>

                <div class="my-6 flex justify-center">
                    <div class="inline-block bg-white p-2">
                        {!! $qrSvg !!}
                    </div>
                </div>

                <p class="text-sm font-semibold">Escanea el código QR</p>
                <p class="mt-1 text-xs text-gray-600 break-all font-mono">{{ $bookingUrl }}</p>
            </div>
        </x-filament::section>

        <script>
            function downloadBookingQrPng() {
                const svg = document.querySelector('#booking-qr svg');
                if (!svg) return;
                const xml = new XMLSerializer().serializeToString(svg);
                const img = new Image();
                img.onload = () => {
                    const size = 1024;
                    const canvas = document.createElement('canvas');
                    canvas.width = size;
                    canvas.height = size;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, size, size);
                    ctx.drawImage(img, 0, 0, size, size);
                    canvas.toBlob((blob) => {
                        const link = document.createElement('a');
                        link.href = URL.createObjectURL(blob);
                        link.download = 'qr-reservas.png';
                        link.click();
                        URL.revokeObjectURL(link.href);
                    }, 'image/png');
                };
                img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(xml);
            }
        </script>
    @endif
</x-filament-panels::page>
