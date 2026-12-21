<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            Suscripción privada iCalendar (RFC 5545)
        </x-slot>
        <x-slot name="description">
            Añade este enlace en Google Calendar, Apple Calendar o Microsoft Outlook para ver automáticamente tus próximas reservas confirmadas.
        </x-slot>

        <div x-data="{ copied: false }" class="space-y-4">
            <div class="flex flex-col sm:flex-row gap-2">
                <input
                    type="text"
                    readonly
                    value="{{ $feedUrl }}"
                    x-ref="pageIcsInput"
                    class="flex-1 rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 px-3 py-2 text-xs font-mono text-gray-800 dark:text-gray-200"
                >
                <div class="flex gap-2 shrink-0">
                    <x-filament::button
                        type="button"
                        color="primary"
                        x-on:click="
                            navigator.clipboard?.writeText($refs.pageIcsInput.value);
                            copied = true;
                            setTimeout(() => copied = false, 2000);
                        "
                    >
                        <span x-show="!copied">Copiar URL .ics</span>
                        <span x-show="copied" x-cloak>Copiada</span>
                    </x-filament::button>

                    <x-filament::button
                        type="button"
                        color="danger"
                        outlined
                        wire:click="regenerateToken"
                        wire:confirm="Se invalidará la URL anterior de forma inmediata. ¿Deseas regenerar el token?"
                    >
                        Regenerar token
                    </x-filament::button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 text-sm text-gray-600 dark:text-gray-300">
                <div class="rounded-lg border border-gray-200 dark:border-gray-800 p-4">
                    <p class="font-semibold text-gray-900 dark:text-white mb-1">Google Calendar</p>
                    <p class="text-xs">Otros calendarios &gt; Añadir &gt; Desde URL &gt; Pega tu enlace .ics y pulsa Añadir calendario. Google actualiza las suscripciones por URL cada varias horas (no en tiempo real); si necesitas ver una cita al instante, importa su archivo .ics.</p>
                </div>
                <div class="rounded-lg border border-gray-200 dark:border-gray-800 p-4">
                    <p class="font-semibold text-gray-900 dark:text-white mb-1">Apple Calendar (iOS / macOS)</p>
                    <p class="text-xs">Ajustes &gt; Calendario &gt; Cuentas &gt; Añadir cuenta &gt; Otra &gt; Añadir calendario suscrito.</p>
                </div>
                <div class="rounded-lg border border-gray-200 dark:border-gray-800 p-4">
                    <p class="font-semibold text-gray-900 dark:text-white mb-1">Privacidad RGPD</p>
                    <p class="text-xs">Nunca se exponen correos electrónicos, teléfonos ni notas sensibles. Si compartes el enlace por error, pulsa Regenerar token.</p>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-panels::page>
