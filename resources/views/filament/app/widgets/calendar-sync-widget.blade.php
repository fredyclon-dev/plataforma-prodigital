<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Sincronizar Calendario (.ics)
        </x-slot>
        <x-slot name="description">
            Compatible con Google Calendar, Apple Calendar y Outlook. Por RGPD, el feed solo muestra servicio, horario, nombre de pila y código de reserva (sin correo ni teléfono).
        </x-slot>

        <div
            x-data="{ copied: false }"
            class="flex flex-col gap-3"
        >
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <input
                    type="text"
                    readonly
                    value="{{ $feedUrl }}"
                    x-ref="icsInput"
                    class="flex-1 rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 px-3 py-2 text-xs font-mono text-gray-800 dark:text-gray-200"
                >
                <div class="flex items-center gap-2 shrink-0">
                    <x-filament::button
                        type="button"
                        color="primary"
                        size="sm"
                        x-on:click="
                            navigator.clipboard?.writeText($refs.icsInput.value);
                            copied = true;
                            setTimeout(() => copied = false, 2000);
                        "
                    >
                        <span x-show="!copied">Copiar URL .ics</span>
                        <span x-show="copied" x-cloak>Copiada</span>
                    </x-filament::button>

                    <x-filament::button
                        type="button"
                        color="gray"
                        size="sm"
                        wire:click="regenerateToken"
                        wire:confirm="Al regenerar el token, el enlace anterior dejará de funcionar al instante. ¿Continuar?"
                    >
                        Regenerar token
                    </x-filament::button>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
