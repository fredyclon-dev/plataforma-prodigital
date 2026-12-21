<?php

namespace App\Filament\App\Pages;

use App\Models\CatalogSetting;
use App\Models\Module;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;

/**
 * @property Form $form
 */
class CatalogSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Catálogo y Pedidos';

    protected static ?string $navigationLabel = 'Ajustes de pedidos';

    protected static ?string $title = 'Ajustes de pedidos';

    protected static ?string $slug = 'catalog-settings';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.app.pages.catalog-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    public string $activeModuleKey = Module::KEY_LATINOS;

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Tenant && $tenant->hasAnyActiveModule(Module::CATALOG_MODULE_KEYS);
    }

    public function mount(): void
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Tenant) {
            abort(403);
        }

        $available = $this->availableModuleKeys($tenant);
        if ($available === []) {
            abort(403);
        }

        $this->activeModuleKey = $available[0];
        $this->loadSettingsForModule($this->activeModuleKey);
    }

    public function updatedActiveModuleKey(string $moduleKey): void
    {
        $tenant = Filament::getTenant();
        if (! $tenant instanceof Tenant || ! in_array($moduleKey, $this->availableModuleKeys($tenant), true)) {
            return;
        }

        $this->loadSettingsForModule($moduleKey);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Formas de entrega y franjas horarias')
                    ->description('Configura si tu tienda ofrece reparto a domicilio, recogida en tienda o ambos, y las franjas horarias disponibles.')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Toggle::make('delivery_enabled')
                            ->label('Reparto a domicilio activo')
                            ->live()
                            ->default(true),
                        Forms\Components\Toggle::make('pickup_enabled')
                            ->label('Recogida en tienda activa')
                            ->live()
                            ->default(true),
                        Forms\Components\Repeater::make('delivery_slots')
                            ->label('Franjas de reparto (máx. 10)')
                            ->schema([
                                Forms\Components\TextInput::make('label')
                                    ->label('Franja horaria')
                                    ->required()
                                    ->maxLength(80)
                                    ->placeholder('Ej. Mañana (10:00 - 14:00)'),
                            ])
                            ->addActionLabel('Añadir franja')
                            ->reorderable()
                            ->maxItems(10)
                            ->visible(fn (Forms\Get $get): bool => (bool) $get('delivery_enabled'))
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('pickup_label')
                            ->label('Texto para recogida')
                            ->maxLength(80)
                            ->placeholder('Recogida en tienda')
                            ->required(fn (Forms\Get $get): bool => (bool) $get('pickup_enabled'))
                            ->visible(fn (Forms\Get $get): bool => (bool) $get('pickup_enabled'))
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Gastos de envío y pedido mínimo (solo reparto)')
                    ->description('La recogida en tienda nunca tiene gastos ni pedido mínimo.')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('delivery_fee')
                            ->label('Gastos de envío (EUR)')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01')
                            ->prefix('EUR')
                            ->placeholder('0.00')
                            ->helperText('Vacío o 0 para envío gratuito.'),
                        Forms\Components\TextInput::make('free_delivery_from')
                            ->label('Envío gratis a partir de (EUR)')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01')
                            ->prefix('EUR')
                            ->placeholder('Ej. 35.00')
                            ->helperText('Opcional. Si el subtotal alcanza este importe, el envío es gratis.'),
                        Forms\Components\TextInput::make('min_order_amount')
                            ->label('Pedido mínimo reparto (EUR)')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01')
                            ->prefix('EUR')
                            ->placeholder('Ej. 15.00')
                            ->helperText('Opcional. Impide enviar pedidos de reparto por debajo de este importe.'),
                    ]),

                Forms\Components\Section::make('Formas de pago al entregar o recoger')
                    ->description('No se realiza ningún cobro online. Selecciona los métodos aceptados al entregar o recoger el pedido.')
                    ->schema([
                        Forms\Components\CheckboxList::make('payment_methods')
                            ->label('Métodos permitidos')
                            ->options(CatalogSetting::PAYMENT_METHODS)
                            ->required()
                            ->minItems(1)
                            ->columns(1),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $tenant = Filament::getTenant();
        if (! $tenant instanceof Tenant || ! in_array($this->activeModuleKey, $this->availableModuleKeys($tenant), true)) {
            abort(403);
        }

        $state = $this->form->getState();

        $deliveryEnabled = (bool) ($state['delivery_enabled'] ?? false);
        $pickupEnabled = (bool) ($state['pickup_enabled'] ?? false);

        if (! $deliveryEnabled && ! $pickupEnabled) {
            throw ValidationException::withMessages([
                'data.delivery_enabled' => 'Debes activar al menos una forma de entrega (reparto o recogida).',
            ]);
        }

        $slots = collect($state['delivery_slots'] ?? [])
            ->map(fn ($row) => is_array($row) ? trim((string) ($row['label'] ?? '')) : trim((string) $row))
            ->filter(fn (string $label) => $label !== '')
            ->values();

        if ($deliveryEnabled && $slots->isEmpty()) {
            throw ValidationException::withMessages([
                'data.delivery_slots' => 'Añade al menos una franja horaria cuando el reparto esté activo.',
            ]);
        }

        if ($slots->count() > 10) {
            throw ValidationException::withMessages([
                'data.delivery_slots' => 'Puedes configurar como máximo 10 franjas horarias.',
            ]);
        }

        foreach ($slots as $slot) {
            if (mb_strlen($slot) > 80) {
                throw ValidationException::withMessages([
                    'data.delivery_slots' => 'Cada franja horaria puede tener como máximo 80 caracteres.',
                ]);
            }
        }

        $pickupLabel = trim((string) ($state['pickup_label'] ?? ''));
        if ($pickupEnabled && $pickupLabel === '') {
            throw ValidationException::withMessages([
                'data.pickup_label' => 'Indica el texto para la recogida en tienda.',
            ]);
        }

        $deliveryFee = $this->normalizeAmount($state['delivery_fee'] ?? null, 'data.delivery_fee');
        $freeDeliveryFrom = $this->normalizeAmount($state['free_delivery_from'] ?? null, 'data.free_delivery_from');
        $minOrderAmount = $this->normalizeAmount($state['min_order_amount'] ?? null, 'data.min_order_amount');

        $allowedPaymentKeys = array_keys(CatalogSetting::PAYMENT_METHODS);
        $paymentMethods = collect($state['payment_methods'] ?? [])
            ->map(fn ($method) => trim((string) $method))
            ->filter(fn (string $method) => in_array($method, $allowedPaymentKeys, true))
            ->unique()
            ->values()
            ->all();

        if ($paymentMethods === []) {
            throw ValidationException::withMessages([
                'data.payment_methods' => 'Selecciona al menos una forma de pago permitida.',
            ]);
        }

        CatalogSetting::updateOrCreate(
            ['module_key' => $this->activeModuleKey],
            [
                'delivery_enabled' => $deliveryEnabled,
                'delivery_slots' => $slots->all(),
                'pickup_enabled' => $pickupEnabled,
                'pickup_label' => $pickupLabel !== '' ? $pickupLabel : CatalogSetting::DEFAULT_PICKUP_LABEL,
                'delivery_fee' => $deliveryFee,
                'free_delivery_from' => $freeDeliveryFrom,
                'min_order_amount' => $minOrderAmount,
                'payment_methods' => $paymentMethods,
            ]
        );

        Notification::make()
            ->title('Ajustes de pedidos guardados')
            ->success()
            ->send();
    }

    /**
     * @return array<int, string>
     */
    public function availableModuleKeys(Tenant $tenant): array
    {
        return collect(Module::CATALOG_MODULE_KEYS)
            ->filter(fn (string $key) => $tenant->hasActiveModule($key))
            ->values()
            ->all();
    }

    protected function loadSettingsForModule(string $moduleKey): void
    {
        $settings = CatalogSetting::forModule($moduleKey);

        $this->form->fill([
            'delivery_enabled' => (bool) $settings->delivery_enabled,
            'delivery_slots' => collect($settings->effectiveDeliverySlots())
                ->map(fn (string $slot): array => ['label' => $slot])
                ->all(),
            'pickup_enabled' => (bool) $settings->pickup_enabled,
            'pickup_label' => $settings->effectivePickupLabel(),
            'delivery_fee' => $settings->delivery_fee,
            'free_delivery_from' => $settings->free_delivery_from,
            'min_order_amount' => $settings->min_order_amount,
            'payment_methods' => $settings->effectivePaymentMethods(),
        ]);
    }

    protected function normalizeAmount(mixed $value, string $field): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value) || (float) $value < 0) {
            throw ValidationException::withMessages([
                $field => 'El importe no puede ser negativo.',
            ]);
        }

        return number_format(round((float) $value, 2), 2, '.', '');
    }
}
