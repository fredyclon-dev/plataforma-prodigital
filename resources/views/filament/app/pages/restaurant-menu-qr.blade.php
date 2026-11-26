<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            Tarjeta QR para mesas — {{ $tenantName }}
        </x-slot>
        <x-slot name="description">
            Imprime esta tarjeta y colócala en las mesas para que los clientes consulten la carta con filtros de alérgenos o reserven mesa directamente.
        </x-slot>

        <div class="flex flex-col md:flex-row items-start gap-8">
            <div id="printable-qr-card" class="rounded-lg border border-gray-300 bg-white p-6 text-center w-full max-w-xs">
                <p class="text-xs uppercase tracking-widest text-gray-500 font-semibold">Carta Digital</p>
                <p class="mt-1 text-lg font-bold text-gray-900">{{ $tenantName }}</p>

                <div class="my-5 flex items-center justify-center">
                    @if ($qrSvg)
                        {!! $qrSvg !!}
                    @else
                        <div class="w-48 h-48 border border-dashed border-gray-300 flex items-center justify-center text-xs text-gray-500 px-3">
                            Escanea o accede a {{ $menuUrl }}
                        </div>
                    @endif
                </div>

                <p class="text-xs text-gray-600">Escanea con la cámara para ver platos, alérgenos y reservar mesa.</p>
                <p class="mt-2 text-[11px] font-mono text-gray-500 break-all">{{ $menuUrl }}</p>
            </div>

            <div class="space-y-4 flex-1" x-data="{ copied: false }">
                <div>
                    <p class="text-xs font-medium text-gray-600 dark:text-gray-300 mb-1.5">Dirección pública de tu carta</p>
                    <input
                        type="text"
                        readonly
                        value="{{ $menuUrl }}"
                        x-ref="menuUrlInput"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 px-3 py-2 text-xs font-mono text-gray-800 dark:text-gray-200"
                    >
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-filament::button type="button" color="primary" onclick="window.print()">
                        Imprimir tarjeta QR
                    </x-filament::button>

                    <x-filament::button
                        type="button"
                        color="gray"
                        x-on:click="
                            navigator.clipboard?.writeText($refs.menuUrlInput.value);
                            copied = true;
                            setTimeout(() => copied = false, 2000);
                        "
                    >
                        <span x-show="!copied">Copiar enlace</span>
                        <span x-show="copied" x-cloak>Copiado</span>
                    </x-filament::button>

                    <x-filament::button tag="a" href="{{ $menuUrl }}" target="_blank" color="gray" outlined>
                        Abrir carta pública
                    </x-filament::button>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-panels::page>
