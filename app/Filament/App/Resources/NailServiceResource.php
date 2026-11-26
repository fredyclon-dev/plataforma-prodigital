<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Filament\App\Resources\NailServiceResource\Pages;
use App\Models\Module;
use App\Models\NailService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class NailServiceResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = NailService::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'Uñas y Estética';

    protected static ?string $modelLabel = 'Tratamiento';

    protected static ?string $pluralModelLabel = 'Tratamientos';

    protected static ?int $navigationSort = 2;

    protected static function requiredModuleKeys(): array
    {
        return [Module::KEY_NAILS];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Detalle del tratamiento')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('category')
                            ->label('Categoría')
                            ->options(NailService::CATEGORIES)
                            ->required()
                            ->default(NailService::CATEGORY_MANICURA),
                        Forms\Components\TextInput::make('duration_minutes')
                            ->label('Duración (min)')
                            ->numeric()
                            ->required()
                            ->minValue(10)
                            ->maxValue(240)
                            ->default(45)
                            ->suffix('min'),
                        Forms\Components\TextInput::make('price')
                            ->label('Precio (EUR)')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->prefix('EUR'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Disponible online')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Tratamiento')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category')
                    ->label('Categoría')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => NailService::CATEGORIES[$state] ?? $state),
                Tables\Columns\TextColumn::make('duration_minutes')
                    ->label('Duración')
                    ->suffix(' min')
                    ->sortable(),
                Tables\Columns\TextColumn::make('price')
                    ->label('Precio')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Categoría')
                    ->options(NailService::CATEGORIES),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNailServices::route('/'),
            'create' => Pages\CreateNailService::route('/create'),
            'edit' => Pages\EditNailService::route('/{record}/edit'),
        ];
    }
}
