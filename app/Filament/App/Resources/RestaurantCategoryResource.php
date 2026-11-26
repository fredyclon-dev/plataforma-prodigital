<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Filament\App\Resources\RestaurantCategoryResource\Pages;
use App\Models\Module;
use App\Models\RestaurantCategory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RestaurantCategoryResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = RestaurantCategory::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-list-bullet';

    protected static ?string $navigationGroup = 'Restaurante';

    protected static ?string $modelLabel = 'Categoría de Carta';

    protected static ?string $pluralModelLabel = 'Categorías de Carta';

    protected static ?int $navigationSort = 2;

    protected static function requiredModuleKeys(): array
    {
        return [Module::KEY_RESTAURANTE];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Sección de carta')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre de categoría')
                            ->required()
                            ->maxLength(120)
                            ->placeholder('Ej. Entrantes, Arroces, Postres'),
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Orden de visualización')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Visible en carta QR')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Orden')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Categoría')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('dishes_count')
                    ->label('Platos')
                    ->counts('dishes'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRestaurantCategories::route('/'),
            'create' => Pages\CreateRestaurantCategory::route('/create'),
            'edit' => Pages\EditRestaurantCategory::route('/{record}/edit'),
        ];
    }
}
