<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\CatalogOrderResource\Pages;
use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Models\CatalogOrder;
use App\Models\CatalogSetting;
use App\Models\Module;
use App\Models\Tenant;
use App\Services\Cashflow\CashflowService;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CatalogOrderResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = CatalogOrder::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Catálogo y Pedidos';

    protected static ?string $modelLabel = 'Pedido';

    protected static ?string $pluralModelLabel = 'Pedidos';

    protected static ?int $navigationSort = 1;

    protected static function requiredModuleKeys(): array
    {
        return Module::CATALOG_MODULE_KEYS;
    }

    public static function getNavigationBadge(): ?string
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Tenant) {
            return null;
        }

        $pendingCount = CatalogOrder::where('tenant_id', $tenant->getKey())
            ->where('status', CatalogOrder::STATUS_PENDING)
            ->count();

        return $pendingCount > 0 ? (string) $pendingCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Detalle del pedido')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('order_code')
                            ->label('Código')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options(CatalogOrder::STATUSES)
                            ->required(),
                        Forms\Components\Select::make('customer_id')
                            ->label('Cliente')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('module_key')
                            ->label('Canal')
                            ->options([
                                Module::KEY_LATINOS => 'Latinos (/l)',
                                Module::KEY_DISTRIBUIDORA => 'Distribuidora (/d)',
                            ])
                            ->required(),
                        Forms\Components\Select::make('fulfilment')
                            ->label('Forma de entrega')
                            ->options(CatalogOrder::FULFILMENTS)
                            ->default(CatalogOrder::FULFILMENT_DELIVERY)
                            ->live()
                            ->required(),
                        Forms\Components\TextInput::make('delivery_zone')
                            ->label('Dirección / Zona de reparto')
                            ->required(fn (Forms\Get $get): bool => ($get('fulfilment') ?? CatalogOrder::FULFILMENT_DELIVERY) === CatalogOrder::FULFILMENT_DELIVERY)
                            ->placeholder('Sin dirección (recogida en tienda)'),
                        Forms\Components\TextInput::make('delivery_slot')
                            ->label('Franja / Recogida')
                            ->required(),
                        Forms\Components\TextInput::make('subtotal')
                            ->label('Subtotal (EUR)')
                            ->numeric()
                            ->prefix('EUR')
                            ->required(),
                        Forms\Components\TextInput::make('delivery_fee')
                            ->label('Gastos de envío (EUR)')
                            ->numeric()
                            ->prefix('EUR')
                            ->default(0)
                            ->required(),
                        Forms\Components\TextInput::make('total')
                            ->label('Total (EUR)')
                            ->numeric()
                            ->prefix('EUR')
                            ->required(),
                        Forms\Components\Select::make('payment_method')
                            ->label('Forma de pago al entregar')
                            ->options(CatalogSetting::PAYMENT_METHODS)
                            ->default(CatalogSetting::PAYMENT_EFECTIVO),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observaciones')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('order_code')
                    ->label('Código')
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->description(fn (CatalogOrder $record): string => $record->customer?->phone ?? '')
                    ->searchable(),
                Tables\Columns\TextColumn::make('fulfilment')
                    ->label('Entrega')
                    ->formatStateUsing(fn (?string $state): string => CatalogOrder::FULFILMENTS[$state ?? CatalogOrder::FULFILMENT_DELIVERY] ?? 'Reparto a domicilio')
                    ->description(fn (CatalogOrder $record): string => trim(implode(' · ', array_filter([$record->delivery_zone, $record->delivery_slot])))),
                Tables\Columns\TextColumn::make('total')
                    ->label('Total')
                    ->money('EUR')
                    ->description(fn (CatalogOrder $record): string => (float) $record->delivery_fee > 0
                        ? 'Subtotal '.number_format((float) $record->subtotal, 2, ',', '.').' € + '.number_format((float) $record->delivery_fee, 2, ',', '.').' € envío'
                        : 'Envío gratis')
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Pago')
                    ->formatStateUsing(fn (?string $state, CatalogOrder $record): string => $record->paymentMethodLabel())
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => CatalogOrder::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        CatalogOrder::STATUS_DELIVERED => 'success',
                        CatalogOrder::STATUS_CANCELLED => 'danger',
                        CatalogOrder::STATUS_PREPARING, CatalogOrder::STATUS_CONFIRMED => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options(CatalogOrder::STATUSES),
            ])
            ->actions([
                Tables\Actions\Action::make('mark_delivered')
                    ->label('Entregado')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (CatalogOrder $record): bool => $record->status !== CatalogOrder::STATUS_DELIVERED && $record->status !== CatalogOrder::STATUS_CANCELLED)
                    ->action(function (CatalogOrder $record, CashflowService $cashflowService): void {
                        $record->update(['status' => CatalogOrder::STATUS_DELIVERED]);
                        $movement = $cashflowService->recordFromCatalogOrder($record);

                        Notification::make()
                            ->title('Pedido marcado como entregado')
                            ->body($movement ? 'Ingreso registrado en Tesorería.' : 'Estado actualizado correctamente.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCatalogOrders::route('/'),
            'create' => Pages\CreateCatalogOrder::route('/create'),
            'edit' => Pages\EditCatalogOrder::route('/{record}/edit'),
        ];
    }
}
