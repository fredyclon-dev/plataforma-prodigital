<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Filament\App\Resources\QuoteRequestResource\Pages;
use App\Models\Module;
use App\Models\QuoteRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class QuoteRequestResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = QuoteRequest::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Presupuestos y Servicios';

    protected static ?string $modelLabel = 'Solicitud de Presupuesto';

    protected static ?string $pluralModelLabel = 'Solicitudes de Presupuesto';

    protected static ?int $navigationSort = 1;

    protected static function requiredModuleKeys(): array
    {
        return Module::QUOTES_MODULE_KEYS;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Lead y estimación')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('quote_code')
                            ->label('Referencia')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options(QuoteRequest::STATUSES)
                            ->required()
                            ->default(QuoteRequest::STATUS_NEW),
                        Forms\Components\Select::make('customer_id')
                            ->label('Cliente')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('module_key')
                            ->label('Vertical')
                            ->options([
                                Module::KEY_REFORMAS => 'Reformas (/ref)',
                                Module::KEY_LIMPIEZA => 'Limpieza (/lim)',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('service_type')
                            ->label('Tipo de servicio')
                            ->required(),
                        Forms\Components\TextInput::make('estimated_area_or_hours')
                            ->label('Superficie (m²) / Horas')
                            ->numeric()
                            ->required(),
                        Forms\Components\TextInput::make('location_zone')
                            ->label('Municipio / Zona')
                            ->required(),
                        Forms\Components\DatePicker::make('preferred_date')
                            ->label('Fecha deseada'),
                        Forms\Components\TextInput::make('estimated_budget')
                            ->label('Estimación orientativa (EUR)')
                            ->numeric()
                            ->prefix('EUR'),
                        Forms\Components\Textarea::make('details')
                            ->label('Detalles del cliente')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('quote_code')->label('Ref.')->badge()->color('gray')->searchable(),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->description(fn (QuoteRequest $record): string => $record->customer?->phone ?? '')
                    ->searchable(),
                Tables\Columns\TextColumn::make('service_type')
                    ->label('Servicio')
                    ->description(fn (QuoteRequest $record): string => $record->location_zone),
                Tables\Columns\TextColumn::make('estimated_budget')
                    ->label('Estimación')
                    ->money('EUR')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => QuoteRequest::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        QuoteRequest::STATUS_WON => 'success',
                        QuoteRequest::STATUS_LOST => 'danger',
                        QuoteRequest::STATUS_QUOTED, QuoteRequest::STATUS_CONTACTED => 'warning',
                        default => 'primary',
                    }),
                Tables\Columns\TextColumn::make('created_at')->label('Fecha')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options(QuoteRequest::STATUSES),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuoteRequests::route('/'),
            'create' => Pages\CreateQuoteRequest::route('/create'),
            'edit' => Pages\EditQuoteRequest::route('/{record}/edit'),
        ];
    }
}
