<x-filament-panels::page>
    @php
        $tenant = \Filament\Facades\Filament::getTenant();
        $modules = $tenant instanceof \App\Models\Tenant ? $this->availableModuleKeys($tenant) : [];
    @endphp

    @if (count($modules) > 1)
        <div class="mb-4 flex items-center gap-3">
            <label for="activeModuleKey" class="text-sm font-medium text-gray-700 dark:text-gray-200">
                Canal de catálogo:
            </label>
            <select
                id="activeModuleKey"
                wire:model.live="activeModuleKey"
                class="rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-1.5 text-sm"
            >
                @foreach ($modules as $key)
                    <option value="{{ $key }}">
                        {{ $key === \App\Models\Module::KEY_DISTRIBUIDORA ? 'Distribuidora (/d)' : 'Productos Latinos (/l)' }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" color="primary">
                Guardar ajustes
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
