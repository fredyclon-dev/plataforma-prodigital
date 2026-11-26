<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Filament\App\Resources\RestaurantReservationResource\Pages;
use App\Models\Module;
use App\Models\RestaurantReservation;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RestaurantReservationResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = RestaurantReservation::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Restaurante';

    protected static ?string $modelLabel = 'Reserva de Mesa';

    protected static ?string $pluralModelLabel = 'Reservas de Mesas';

    protected static ?int $navigationSort = 1;

    protected static function requiredModuleKeys(): array
    {
        return [Module::KEY_RESTAURANTE];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos de la reserva')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('customer_id')
                            ->label('Cliente')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->label('Nombre')->required(),
                                Forms\Components\TextInput::make('phone')->label('Teléfono')->required(),
                                Forms\Components\TextInput::make('email')->label('Correo')->email(),
                            ]),
                        Forms\Components\Select::make('table_id')
                            ->label('Mesa asignada (opcional)')
                            ->relationship('table', 'name', fn ($query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\DatePicker::make('date')
                            ->label('Fecha')
                            ->required()
                            ->default(today()),
                        Forms\Components\TimePicker::make('time_slot')
                            ->label('Turno / Hora')
                            ->seconds(false)
                            ->required(),
                        Forms\Components\TextInput::make('party_size')
                            ->label('Comensales')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->maxValue(24)
                            ->default(2),
                        Forms\Components\Select::make('zone_preference')
                            ->label('Preferencia de zona')
                            ->options(RestaurantReservation::ZONE_PREFERENCES)
                            ->default(RestaurantReservation::ZONE_INDIFERENTE)
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options([
                                RestaurantReservation::STATUS_CONFIRMED => 'Confirmada',
                                RestaurantReservation::STATUS_SEATED => 'En mesa',
                                RestaurantReservation::STATUS_COMPLETED => 'Completada',
                                RestaurantReservation::STATUS_CANCELLED => 'Cancelada',
                            ])
                            ->default(RestaurantReservation::STATUS_CONFIRMED)
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Alergias o peticiones')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('booking_code')
                    ->label('Código')
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                Tables\Columns\TextColumn::make('date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('time_slot')
                    ->label('Hora')
                    ->formatStateUsing(fn ($state): string => substr((string) $state, 0, 5)),
                Tables\Columns\TextColumn::make('party_size')
                    ->label('Pers.')
                    ->sortable(),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->description(fn (RestaurantReservation $record): string => $record->customer?->phone ?? '')
                    ->searchable(),
                Tables\Columns\TextColumn::make('table.name')
                    ->label('Mesa')
                    ->placeholder('Sin asignar'),
                Tables\Columns\TextColumn::make('zone_preference')
                    ->label('Zona')
                    ->formatStateUsing(fn (string $state): string => RestaurantReservation::ZONE_PREFERENCES[$state] ?? $state),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        RestaurantReservation::STATUS_SEATED => 'En mesa',
                        RestaurantReservation::STATUS_COMPLETED => 'Completada',
                        RestaurantReservation::STATUS_CANCELLED => 'Cancelada',
                        default => 'Confirmada',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        RestaurantReservation::STATUS_SEATED => 'warning',
                        RestaurantReservation::STATUS_COMPLETED => 'success',
                        RestaurantReservation::STATUS_CANCELLED => 'danger',
                        default => 'primary',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        RestaurantReservation::STATUS_CONFIRMED => 'Confirmada',
                        RestaurantReservation::STATUS_SEATED => 'En mesa',
                        RestaurantReservation::STATUS_COMPLETED => 'Completada',
                        RestaurantReservation::STATUS_CANCELLED => 'Cancelada',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('seat')
                    ->label('Sentar')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (RestaurantReservation $record): bool => $record->status === RestaurantReservation::STATUS_CONFIRMED)
                    ->action(fn (RestaurantReservation $record) => $record->update(['status' => RestaurantReservation::STATUS_SEATED])),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRestaurantReservations::route('/'),
            'create' => Pages\CreateRestaurantReservation::route('/create'),
            'edit' => Pages\EditRestaurantReservation::route('/{record}/edit'),
        ];
    }
}
