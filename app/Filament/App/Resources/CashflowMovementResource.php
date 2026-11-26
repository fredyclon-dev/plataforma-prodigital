<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\CashflowMovementResource\Pages;
use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Models\CashflowMovement;
use App\Models\Module;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CashflowMovementResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = CashflowMovement::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Tesorería';

    protected static ?string $modelLabel = 'Movimiento de Caja';

    protected static ?string $pluralModelLabel = 'Control de Caja';

    protected static ?int $navigationSort = 1;

    protected static function requiredModuleKeys(): array
    {
        return [Module::KEY_TESORERIA];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Apunte operativo de caja')
                    ->description('Control interno de ingresos y gastos exportable para tu gestoría.')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label('Tipo')
                            ->options(CashflowMovement::TYPES)
                            ->required()
                            ->default(CashflowMovement::TYPE_INCOME),
                        Forms\Components\Select::make('category')
                            ->label('Categoría')
                            ->options(CashflowMovement::CATEGORIES)
                            ->required()
                            ->default('Servicios'),
                        Forms\Components\TextInput::make('concept')
                            ->label('Concepto')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Importe (EUR)')
                            ->numeric()
                            ->required()
                            ->minValue(0.01)
                            ->prefix('EUR'),
                        Forms\Components\DatePicker::make('movement_date')
                            ->label('Fecha del movimiento')
                            ->required()
                            ->default(today()),
                        Forms\Components\Select::make('payment_method')
                            ->label('Método de pago')
                            ->options(CashflowMovement::PAYMENT_METHODS)
                            ->required()
                            ->default(CashflowMovement::METHOD_CARD),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notas para gestoría')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('movement_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('movement_date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => CashflowMovement::TYPES[$state] ?? $state)
                    ->color(fn (string $state): string => $state === CashflowMovement::TYPE_INCOME ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('category')
                    ->label('Categoría')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('concept')
                    ->label('Concepto')
                    ->searchable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Método')
                    ->formatStateUsing(fn (string $state): string => CashflowMovement::PAYMENT_METHODS[$state] ?? $state),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Importe')
                    ->money('EUR')
                    ->sortable()
                    ->color(fn (CashflowMovement $record): string => $record->type === CashflowMovement::TYPE_INCOME ? 'success' : 'danger'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(CashflowMovement::TYPES),
                Tables\Filters\SelectFilter::make('payment_method')
                    ->label('Método de pago')
                    ->options(CashflowMovement::PAYMENT_METHODS),
                Tables\Filters\Filter::make('movement_date')
                    ->label('Rango de fechas')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Desde'),
                        Forms\Components\DatePicker::make('to')->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('movement_date', '>=', $date))
                            ->when($data['to'] ?? null, fn (Builder $q, $date) => $q->whereDate('movement_date', '<=', $date));
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCashflowMovements::route('/'),
            'create' => Pages\CreateCashflowMovement::route('/create'),
            'edit' => Pages\EditCashflowMovement::route('/{record}/edit'),
        ];
    }
}
