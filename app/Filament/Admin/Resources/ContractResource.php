<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ContractResource\Pages;
use App\Models\Contract;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ContractResource extends Resource
{
    protected static ?string $model = Contract::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-check';

    protected static ?string $navigationGroup = 'Legal y Cumplimiento';

    protected static ?string $modelLabel = 'Contrato';

    protected static ?string $pluralModelLabel = 'Contratos eIDAS';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos del contrato')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('tenant_id')
                            ->label('Negocio')
                            ->relationship('tenant', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('provider')
                            ->label('Proveedor')
                            ->default('yousign')
                            ->required()
                            ->maxLength(32),
                        Forms\Components\TextInput::make('external_id')
                            ->label('ID Externo (Yousign)')
                            ->maxLength(255),
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options([
                                Contract::STATUS_DRAFT => 'Borrador',
                                Contract::STATUS_SENT => 'Enviado',
                                Contract::STATUS_SIGNED => 'Firmado',
                            ])
                            ->required()
                            ->default(Contract::STATUS_DRAFT),
                        Forms\Components\DateTimePicker::make('signed_at')
                            ->label('Firmado el'),
                        Forms\Components\TextInput::make('pdf_url')
                            ->label('URL del PDF')
                            ->maxLength(500),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tenant.name')
                    ->label('Negocio')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('provider')
                    ->label('Proveedor')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('external_id')
                    ->label('Referencia')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Contract::STATUS_SIGNED => 'Firmado',
                        Contract::STATUS_SENT => 'Enviado',
                        default => 'Borrador',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        Contract::STATUS_SIGNED => 'success',
                        Contract::STATUS_SENT => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('signed_at')
                    ->label('Firmado el')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Pendiente'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        Contract::STATUS_DRAFT => 'Borrador',
                        Contract::STATUS_SENT => 'Enviado',
                        Contract::STATUS_SIGNED => 'Firmado',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('mark_signed')
                    ->label('Marcar firmado')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Contract $record): bool => ! $record->isSigned())
                    ->requiresConfirmation()
                    ->action(function (Contract $record): void {
                        $record->update([
                            'status' => Contract::STATUS_SIGNED,
                            'signed_at' => now(),
                        ]);
                        Notification::make()
                            ->title('Contrato marcado como firmado')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContracts::route('/'),
            'create' => Pages\CreateContract::route('/create'),
            'edit' => Pages\EditContract::route('/{record}/edit'),
        ];
    }
}
