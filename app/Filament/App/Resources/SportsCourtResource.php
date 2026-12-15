<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Filament\App\Resources\SportsCourtResource\Pages;
use App\Models\Module;
use App\Models\SportsCourt;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SportsCourtResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = SportsCourt::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationGroup = 'Pistas Deportivas';

    protected static ?string $modelLabel = 'Pista';

    protected static ?string $pluralModelLabel = 'Pistas';

    protected static ?int $navigationSort = 2;

    protected static function requiredModuleKeys(): array
    {
        return [Module::KEY_PISTAS];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Configuración de pista')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre de pista')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Ej. Pista Pádel 1 Panorámica'),
                        Forms\Components\Select::make('sport_type')
                            ->label('Deporte')
                            ->options(SportsCourt::SPORT_TYPES)
                            ->required()
                            ->default(SportsCourt::SPORT_PADEL),
                        Forms\Components\TextInput::make('surface')
                            ->label('Superficie')
                            ->maxLength(120)
                            ->placeholder('Ej. Césped artificial fibrilado'),
                        Forms\Components\FileUpload::make('photo_path')
                            ->label('Fotografía de la pista (opcional)')
                            ->image()
                            ->disk('public')
                            ->directory('sports-courts')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('hourly_rate')
                            ->label('Tarifa por hora (EUR)')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->prefix('EUR'),
                        Forms\Components\Toggle::make('is_covered')
                            ->label('Pista cubierta (Indoor)')
                            ->default(false),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Disponible para reservas')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('photo_path')
                    ->label('Foto')
                    ->disk('public')
                    ->square()
                    ->size(40)
                    ->defaultImageUrl(null),
                Tables\Columns\TextColumn::make('name')
                    ->label('Pista')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('sport_type')
                    ->label('Modalidad')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => SportsCourt::SPORT_TYPES[$state] ?? $state),
                Tables\Columns\TextColumn::make('surface')
                    ->label('Superficie')
                    ->placeholder('Estándar'),
                Tables\Columns\TextColumn::make('hourly_rate')
                    ->label('Tarifa / h')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_covered')
                    ->label('Cubierta')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('sport_type')
                    ->label('Modalidad')
                    ->options(SportsCourt::SPORT_TYPES),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSportsCourts::route('/'),
            'create' => Pages\CreateSportsCourt::route('/create'),
            'edit' => Pages\EditSportsCourt::route('/{record}/edit'),
        ];
    }
}
