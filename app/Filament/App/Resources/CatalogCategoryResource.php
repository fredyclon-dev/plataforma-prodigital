<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\CatalogCategoryResource\Pages;
use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Models\CatalogCategory;
use App\Models\Module;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CatalogCategoryResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = CatalogCategory::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Catálogo y Pedidos';

    protected static ?string $modelLabel = 'Categoría';

    protected static ?string $pluralModelLabel = 'Categorías de Catálogo';

    protected static ?int $navigationSort = 3;

    protected static function requiredModuleKeys(): array
    {
        return Module::CATALOG_MODULE_KEYS;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Categoría de catálogo')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('module_key')
                            ->label('Canal')
                            ->options([
                                Module::KEY_LATINOS => 'Tienda Productos Latinos (/l)',
                                Module::KEY_DISTRIBUIDORA => 'Distribuidora 24h (/d)',
                            ])
                            ->default(function (): string {
                                $tenant = Filament::getTenant();

                                return ($tenant instanceof Tenant && $tenant->hasActiveModule(Module::KEY_DISTRIBUIDORA) && ! $tenant->hasActiveModule(Module::KEY_LATINOS))
                                    ? Module::KEY_DISTRIBUIDORA
                                    : Module::KEY_LATINOS;
                            })
                            ->required(),
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(120),
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Orden')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Activa')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->label('Orden')->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Categoría')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('module_key')->label('Canal')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('products_count')->label('Productos')->counts('products'),
                Tables\Columns\IconColumn::make('is_active')->label('Activa')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCatalogCategories::route('/'),
            'create' => Pages\CreateCatalogCategory::route('/create'),
            'edit' => Pages\EditCatalogCategory::route('/{record}/edit'),
        ];
    }
}
