<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\BarberServiceResource\Pages;
use App\Filament\App\Resources\Concerns\RequiresBarberiaModule;
use App\Models\BarberService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BarberServiceResource extends Resource
{
    use RequiresBarberiaModule;

    protected static ?string $model = BarberService::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-scissors';

    protected static ?string $navigationGroup = 'Barbería';

    protected static ?string $modelLabel = 'Servicio';

    protected static ?string $pluralModelLabel = 'Servicios';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Detalle del servicio')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre del servicio')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('duration_minutes')
                            ->label('Duración (minutos)')
                            ->numeric()
                            ->required()
                            ->minValue(5)
                            ->maxValue(240)
                            ->default(30)
                            ->suffix('min'),
                        Forms\Components\TextInput::make('price')
                            ->label('Precio (EUR)')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->prefix('EUR'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Visible para reservas online')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Servicio')
                    ->searchable()
                    ->sortable(),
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
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBarberServices::route('/'),
            'create' => Pages\CreateBarberService::route('/create'),
            'edit' => Pages\EditBarberService::route('/{record}/edit'),
        ];
    }
}
