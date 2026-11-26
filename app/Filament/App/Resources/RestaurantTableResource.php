<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Filament\App\Resources\RestaurantTableResource\Pages;
use App\Models\Module;
use App\Models\RestaurantTable;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RestaurantTableResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = RestaurantTable::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-table-cells';

    protected static ?string $navigationGroup = 'Restaurante';

    protected static ?string $modelLabel = 'Mesa';

    protected static ?string $pluralModelLabel = 'Mesas y Zonas';

    protected static ?int $navigationSort = 4;

    protected static function requiredModuleKeys(): array
    {
        return [Module::KEY_RESTAURANTE];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Configuración de mesa')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Identificador de mesa')
                            ->required()
                            ->maxLength(64)
                            ->placeholder('Ej. Mesa 01, Terraza A'),
                        Forms\Components\TextInput::make('capacity')
                            ->label('Capacidad (comensales)')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->maxValue(24)
                            ->default(4),
                        Forms\Components\Select::make('zone')
                            ->label('Zona')
                            ->options(RestaurantTable::ZONES)
                            ->required()
                            ->default(RestaurantTable::ZONE_INTERIOR),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Mesa operativa')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Mesa')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('capacity')
                    ->label('Capacidad')
                    ->suffix(' pers.')
                    ->sortable(),
                Tables\Columns\TextColumn::make('zone')
                    ->label('Zona')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => RestaurantTable::ZONES[$state] ?? $state),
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
            'index' => Pages\ListRestaurantTables::route('/'),
            'create' => Pages\CreateRestaurantTable::route('/create'),
            'edit' => Pages\EditRestaurantTable::route('/{record}/edit'),
        ];
    }
}
