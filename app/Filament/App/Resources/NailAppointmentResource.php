<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Filament\App\Resources\NailAppointmentResource\Pages;
use App\Models\Module;
use App\Models\NailAppointment;
use App\Models\NailService;
use Carbon\Carbon;
use Closure;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class NailAppointmentResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = NailAppointment::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Uñas y Estética';

    protected static ?string $modelLabel = 'Cita de Estética';

    protected static ?string $pluralModelLabel = 'Agenda de Uñas';

    protected static ?int $navigationSort = 1;

    protected static function requiredModuleKeys(): array
    {
        return [Module::KEY_NAILS];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Reserva de tratamiento')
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
                        Forms\Components\Select::make('specialist_id')
                            ->label('Especialista')
                            ->relationship('specialist', 'name', fn ($query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('service_id')
                            ->label('Tratamiento')
                            ->relationship('service', 'name', fn ($query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalculateEndTime($get, $set)),
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options([
                                NailAppointment::STATUS_CONFIRMED => 'Confirmada',
                                NailAppointment::STATUS_COMPLETED => 'Completada',
                                NailAppointment::STATUS_CANCELLED => 'Cancelada',
                            ])
                            ->default(NailAppointment::STATUS_CONFIRMED)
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
                                fn (Forms\Get $get, ?NailAppointment $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record): void {
                                    $tenant = Filament::getTenant();
                                    $specialistId = $get('specialist_id');
                                    $date = $get('date');

                                    if (! $tenant || ! $specialistId || ! $date || ! $value) {
                                        return;
                                    }

                                    $normalized = strlen((string) $value) === 5 ? $value.':00' : (string) $value;

                                    $exists = NailAppointment::query()
                                        ->where('tenant_id', $tenant->getKey())
                                        ->where('specialist_id', $specialistId)
                                        ->whereDate('date', $date)
                                        ->where('start_time', $normalized)
                                        ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                                        ->exists();

                                    if ($exists) {
                                        $fail('Esta especialista ya tiene una cita registrada en esa fecha y hora.');
                                    }
                                },
                            ]),
                        Forms\Components\TimePicker::make('end_time')
                            ->label('Hora fin')
                            ->seconds(false)
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notas del servicio')
                            ->rows(2)
                            ->columnSpanFull(),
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

        $service = NailService::find($serviceId);
        if (! $service) {
            return;
        }

        try {
            $set('end_time', Carbon::parse($startTime)->addMinutes($service->duration_minutes)->format('H:i'));
        } catch (\Throwable) {
            // Ignore incomplete time inputs.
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
                    ->formatStateUsing(fn (NailAppointment $record): string => substr((string) $record->start_time, 0, 5).' - '.substr((string) $record->end_time, 0, 5)),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->description(fn (NailAppointment $record): string => $record->customer?->phone ?? '')
                    ->searchable(),
                Tables\Columns\TextColumn::make('specialist.name')
                    ->label('Especialista')
                    ->sortable(),
                Tables\Columns\TextColumn::make('service.name')
                    ->label('Tratamiento'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        NailAppointment::STATUS_COMPLETED => 'Completada',
                        NailAppointment::STATUS_CANCELLED => 'Cancelada',
                        default => 'Confirmada',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        NailAppointment::STATUS_COMPLETED => 'success',
                        NailAppointment::STATUS_CANCELLED => 'danger',
                        default => 'primary',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        NailAppointment::STATUS_CONFIRMED => 'Confirmada',
                        NailAppointment::STATUS_COMPLETED => 'Completada',
                        NailAppointment::STATUS_CANCELLED => 'Cancelada',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('complete')
                    ->label('Completar')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (NailAppointment $record): bool => $record->status === NailAppointment::STATUS_CONFIRMED)
                    ->action(function (NailAppointment $record): void {
                        $record->update(['status' => NailAppointment::STATUS_COMPLETED]);
                        app(\App\Services\Cashflow\CashflowService::class)->recordFromNailAppointment($record);
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNailAppointments::route('/'),
            'create' => Pages\CreateNailAppointment::route('/create'),
            'edit' => Pages\EditNailAppointment::route('/{record}/edit'),
        ];
    }
}
