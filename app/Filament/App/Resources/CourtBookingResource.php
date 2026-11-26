<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Filament\App\Resources\CourtBookingResource\Pages;
use App\Models\CourtBooking;
use App\Models\Module;
use App\Models\SportsCourt;
use Carbon\Carbon;
use Closure;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CourtBookingResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = CourtBooking::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Pistas Deportivas';

    protected static ?string $modelLabel = 'Reserva de Pista';

    protected static ?string $pluralModelLabel = 'Reservas de Pistas';

    protected static ?int $navigationSort = 1;

    protected static function requiredModuleKeys(): array
    {
        return [Module::KEY_PISTAS];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos de la reserva')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('court_id')
                            ->label('Pista')
                            ->relationship('court', 'name', fn ($query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::syncRateAndEnd($get, $set)),
                        Forms\Components\Select::make('customer_id')
                            ->label('Jugador / Cliente')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->label('Nombre')->required(),
                                Forms\Components\TextInput::make('phone')->label('Teléfono')->required(),
                                Forms\Components\TextInput::make('email')->label('Correo')->email(),
                            ]),
                        Forms\Components\DatePicker::make('date')
                            ->label('Fecha')
                            ->required()
                            ->default(today()),
                        Forms\Components\TimePicker::make('start_time')
                            ->label('Hora inicio')
                            ->seconds(false)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::syncRateAndEnd($get, $set))
                            ->rules([
                                fn (Forms\Get $get, ?CourtBooking $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record): void {
                                    $tenant = Filament::getTenant();
                                    $courtId = $get('court_id');
                                    $date = $get('date');

                                    if (! $tenant || ! $courtId || ! $date || ! $value) {
                                        return;
                                    }

                                    $normalized = strlen((string) $value) === 5 ? $value.':00' : (string) $value;

                                    $exists = CourtBooking::query()
                                        ->where('tenant_id', $tenant->getKey())
                                        ->where('court_id', $courtId)
                                        ->whereDate('date', $date)
                                        ->where('start_time', $normalized)
                                        ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                                        ->exists();

                                    if ($exists) {
                                        $fail('Esta pista ya está reservada en esa fecha y franja horaria.');
                                    }
                                },
                            ]),
                        Forms\Components\TimePicker::make('end_time')
                            ->label('Hora fin')
                            ->seconds(false)
                            ->required(),
                        Forms\Components\TextInput::make('total_price')
                            ->label('Importe total (EUR)')
                            ->numeric()
                            ->required()
                            ->prefix('EUR'),
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options([
                                CourtBooking::STATUS_CONFIRMED => 'Confirmada',
                                CourtBooking::STATUS_COMPLETED => 'Completada',
                                CourtBooking::STATUS_CANCELLED => 'Cancelada',
                            ])
                            ->default(CourtBooking::STATUS_CONFIRMED)
                            ->required(),
                    ]),
            ]);
    }

    protected static function syncRateAndEnd(Forms\Get $get, Forms\Set $set): void
    {
        $courtId = $get('court_id');
        $startTime = $get('start_time');

        if ($courtId) {
            $court = SportsCourt::find($courtId);
            if ($court) {
                $set('total_price', $court->hourly_rate);
            }
        }

        if ($startTime) {
            try {
                $set('end_time', Carbon::parse($startTime)->addHour()->format('H:i'));
            } catch (\Throwable) {
                // Ignore incomplete time.
            }
        }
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
                Tables\Columns\TextColumn::make('start_time')
                    ->label('Horario')
                    ->formatStateUsing(fn (CourtBooking $record): string => substr((string) $record->start_time, 0, 5).' - '.substr((string) $record->end_time, 0, 5)),
                Tables\Columns\TextColumn::make('court.name')
                    ->label('Pista')
                    ->sortable(),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->description(fn (CourtBooking $record): string => $record->customer?->phone ?? '')
                    ->searchable(),
                Tables\Columns\TextColumn::make('total_price')
                    ->label('Importe')
                    ->money('EUR'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        CourtBooking::STATUS_COMPLETED => 'Completada',
                        CourtBooking::STATUS_CANCELLED => 'Cancelada',
                        default => 'Confirmada',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        CourtBooking::STATUS_COMPLETED => 'success',
                        CourtBooking::STATUS_CANCELLED => 'danger',
                        default => 'primary',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('court_id')
                    ->label('Pista')
                    ->relationship('court', 'name'),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        CourtBooking::STATUS_CONFIRMED => 'Confirmada',
                        CourtBooking::STATUS_COMPLETED => 'Completada',
                        CourtBooking::STATUS_CANCELLED => 'Cancelada',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('complete')
                    ->label('Completar')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (CourtBooking $record): bool => $record->status === CourtBooking::STATUS_CONFIRMED)
                    ->action(function (CourtBooking $record): void {
                        $record->update(['status' => CourtBooking::STATUS_COMPLETED]);
                        app(\App\Services\Cashflow\CashflowService::class)->recordFromCourtBooking($record);
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourtBookings::route('/'),
            'create' => Pages\CreateCourtBooking::route('/create'),
            'edit' => Pages\EditCourtBooking::route('/{record}/edit'),
        ];
    }
}
