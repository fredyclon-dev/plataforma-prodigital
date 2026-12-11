<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\AppointmentResource\Pages;
use App\Filament\App\Resources\Concerns\RequiresBarberiaModule;
use App\Models\Appointment;
use App\Models\BarberService;
use Carbon\Carbon;
use Closure;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AppointmentResource extends Resource
{
    use RequiresBarberiaModule;

    protected static ?string $model = Appointment::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Barbería';

    protected static ?string $modelLabel = 'Cita';

    protected static ?string $pluralModelLabel = 'Agenda de Citas';

    protected static ?int $navigationSort = 1;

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
                        Forms\Components\Select::make('barber_id')
                            ->label('Barbero')
                            ->relationship('barber', 'name', fn ($query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('service_id')
                            ->label('Servicio')
                            ->relationship('service', 'name', fn ($query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalculateEndTime($get, $set)),
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options([
                                Appointment::STATUS_CONFIRMED => 'Confirmada',
                                Appointment::STATUS_COMPLETED => 'Completada',
                                Appointment::STATUS_CANCELLED => 'Cancelada',
                            ])
                            ->default(Appointment::STATUS_CONFIRMED)
                            ->required(),
                        Forms\Components\DatePicker::make('date')
                            ->label('Fecha')
                            ->required()
                            ->default(today()),
                        Forms\Components\TimePicker::make('start_time')
                            ->label('Hora inicio')
                            ->seconds(false)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalculateEndTime($get, $set))
                            ->rules([
                                fn (Forms\Get $get, ?Appointment $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record): void {
                                    $tenant = Filament::getTenant();
                                    $barberId = $get('barber_id');
                                    $date = $get('date');

                                    if (! $tenant || ! $barberId || ! $date || ! $value) {
                                        return;
                                    }

                                    $normalizedTime = strlen((string) $value) === 5 ? $value.':00' : (string) $value;

                                    $exists = Appointment::query()
                                        ->where('tenant_id', $tenant->getKey())
                                        ->where('barber_id', $barberId)
                                        ->whereDate('date', $date)
                                        ->where('start_time', $normalizedTime)
                                        ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                                        ->exists();

                                    if ($exists) {
                                        $fail('Este barbero ya tiene una cita registrada en esa fecha y hora.');
                                    }
                                },
                            ]),
                        Forms\Components\TimePicker::make('end_time')
                            ->label('Hora fin')
                            ->seconds(false)
                            ->required(),
                        Forms\Components\TextInput::make('booking_code')
                            ->label('Código de reserva')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Generado automáticamente'),
                    ]),
            ]);
    }

    protected static function recalculateEndTime(Forms\Get $get, Forms\Set $set): void
    {
        $serviceId = $get('service_id');
        $startTime = $get('start_time');

        if (! $serviceId || ! $startTime) {
            return;
        }

        $service = BarberService::find($serviceId);
        if (! $service) {
            return;
        }

        try {
            $end = Carbon::parse($startTime)->addMinutes($service->duration_minutes);
            $set('end_time', $end->format('H:i'));
        } catch (\Throwable) {
            // Keep manual value if time is incomplete.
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
                    ->formatStateUsing(fn (Appointment $record): string => substr((string) $record->start_time, 0, 5).' - '.substr((string) $record->end_time, 0, 5)),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->description(fn (Appointment $record): string => $record->customer?->phone ?? '')
                    ->searchable(),
                Tables\Columns\TextColumn::make('barber.name')
                    ->label('Barbero')
                    ->sortable(),
                Tables\Columns\TextColumn::make('service.name')
                    ->label('Servicio')
                    ->description(fn (Appointment $record): string => $record->service ? number_format((float) $record->service->price, 2).' EUR' : ''),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Appointment::STATUS_COMPLETED => 'Completada',
                        Appointment::STATUS_CANCELLED => 'Cancelada',
                        default => 'Confirmada',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        Appointment::STATUS_COMPLETED => 'success',
                        Appointment::STATUS_CANCELLED => 'danger',
                        default => 'primary',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        Appointment::STATUS_CONFIRMED => 'Confirmada',
                        Appointment::STATUS_COMPLETED => 'Completada',
                        Appointment::STATUS_CANCELLED => 'Cancelada',
                    ]),
                Tables\Filters\SelectFilter::make('barber_id')
                    ->label('Barbero')
                    ->relationship('barber', 'name'),
            ])
            ->actions([
                Tables\Actions\Action::make('complete')
                    ->label('Completar')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Appointment $record): bool => $record->status === Appointment::STATUS_CONFIRMED)
                    ->form([
                        Forms\Components\Select::make('payment_method')
                            ->label('Medio de pago')
                            ->options([
                                \App\Models\CashflowMovement::METHOD_CARD => 'Datáfono / tarjeta',
                                \App\Models\CashflowMovement::METHOD_CASH => 'Efectivo',
                            ])
                            ->default(\App\Models\CashflowMovement::METHOD_CARD)
                            ->required(),
                    ])
                    ->action(function (Appointment $record, array $data): void {
                        $record->update(['status' => Appointment::STATUS_COMPLETED]);
                        app(\App\Services\Cashflow\CashflowService::class)
                            ->recordFromBarberAppointment($record, (string) $data['payment_method']);
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppointments::route('/'),
            'create' => Pages\CreateAppointment::route('/create'),
            'edit' => Pages\EditAppointment::route('/{record}/edit'),
        ];
    }
}
