<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Filament\App\Resources\RestaurantDishResource\Pages;
use App\Models\Module;
use App\Models\RestaurantDish;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RestaurantDishResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = RestaurantDish::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Restaurante';

    protected static ?string $modelLabel = 'Plato';

    protected static ?string $pluralModelLabel = 'Carta Digital (Platos)';

    protected static ?int $navigationSort = 3;

    protected static function requiredModuleKeys(): array
    {
        return [Module::KEY_RESTAURANTE];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Ficha del plato')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('category_id')
                            ->label('Categoría')
                            ->relationship('category', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre del plato')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label('Descripción breve')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('photo_path')
                            ->label('Fotografía del plato')
                            ->image()
                            ->directory('restaurant-dishes')
                            ->disk('public')
                            ->helperText('Opcional. Se mostrará junto al plato en la carta digital QR.')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('price')
                            ->label('Precio (EUR)')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->prefix('EUR'),
                        Forms\Components\CheckboxList::make('allergens')
                            ->label('Alérgenos declarados (Reglamento UE 1169/2011)')
                            ->options(RestaurantDish::ALLERGENS)
                            ->columns(3)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_vegetarian')
                            ->label('Apto vegetarianos'),
                        Forms\Components\Toggle::make('is_gluten_free')
                            ->label('Sin gluten'),
                        Forms\Components\Toggle::make('is_available')
                            ->label('Disponible hoy en carta')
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
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Categoría')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Plato')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('price')
                    ->label('Precio')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_vegetarian')
                    ->label('Veg.')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_gluten_free')
                    ->label('Sin gluten')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_available')
                    ->label('Disponible')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Categoría')
                    ->relationship('category', 'name'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRestaurantDishes::route('/'),
            'create' => Pages\CreateRestaurantDish::route('/create'),
            'edit' => Pages\EditRestaurantDish::route('/{record}/edit'),
        ];
    }
}
