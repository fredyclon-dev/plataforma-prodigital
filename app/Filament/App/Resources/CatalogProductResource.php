<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\CatalogProductResource\Pages;
use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Models\CatalogProduct;
use App\Models\Module;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CatalogProductResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = CatalogProduct::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Catálogo y Pedidos';

    protected static ?string $modelLabel = 'Producto';

    protected static ?string $pluralModelLabel = 'Productos';

    protected static ?int $navigationSort = 2;

    protected static function requiredModuleKeys(): array
    {
        return Module::CATALOG_MODULE_KEYS;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Ficha de producto')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('module_key')
                            ->label('Canal')
                            ->options([
                                Module::KEY_LATINOS => 'Tienda Latinos (/l)',
                                Module::KEY_DISTRIBUIDORA => 'Distribuidora (/d)',
                            ])
                            ->default(function (): string {
                                $tenant = Filament::getTenant();

                                return ($tenant instanceof Tenant && $tenant->hasActiveModule(Module::KEY_DISTRIBUIDORA) && ! $tenant->hasActiveModule(Module::KEY_LATINOS))
                                    ? Module::KEY_DISTRIBUIDORA
                                    : Module::KEY_LATINOS;
                            })
                            ->required(),
                        Forms\Components\Select::make('category_id')
                            ->label('Categoría')
                            ->relationship('category', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('sku')
                            ->label('SKU / Referencia')
                            ->maxLength(64),
                        Forms\Components\TextInput::make('unit_label')
                            ->label('Formato / Unidad')
                            ->maxLength(80)
                            ->placeholder('Ej. Caja 12 uds, Paquete 500g'),
                        Forms\Components\TextInput::make('stock_qty')
                            ->label('Stock disponible')
                            ->numeric()
                            ->default(10)
                            ->minValue(0)
                            ->required(),
                        Forms\Components\TextInput::make('price')
                            ->label('Precio habitual (EUR)')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->prefix('EUR'),
                        Forms\Components\TextInput::make('promo_price')
                            ->label('Precio oferta (EUR, opcional)')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('EUR'),
                        Forms\Components\Textarea::make('description')
                            ->label('Descripción')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('photo_path')
                            ->label('Fotografía del producto')
                            ->image()
                            ->directory('catalog-products')
                            ->disk('public')
                            ->helperText('Opcional. Se mostrará junto al artículo en el catálogo público.')
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_weekly_offer')
                            ->label('Destacar en Ofertas de la semana'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Visible en catálogo')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('photo_path')
                    ->label('')
                    ->disk('public')
                    ->square()
                    ->defaultImageUrl(''),
                Tables\Columns\TextColumn::make('name')
                    ->label('Producto')
                    ->description(fn (CatalogProduct $record): string => trim(($record->unit_label ?? '').($record->sku ? ' · '.$record->sku : '')))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Categoría')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('price')
                    ->label('Precio')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('promo_price')
                    ->label('Oferta')
                    ->money('EUR')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('stock_qty')
                    ->label('Stock')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_weekly_offer')
                    ->label('Oferta sem.')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Categoría')
                    ->relationship('category', 'name'),
                Tables\Filters\TernaryFilter::make('is_weekly_offer')
                    ->label('Oferta semanal'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCatalogProducts::route('/'),
            'create' => Pages\CreateCatalogProduct::route('/create'),
            'edit' => Pages\EditCatalogProduct::route('/{record}/edit'),
        ];
    }
}
