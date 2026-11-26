<?php

namespace App\Filament\Admin\Resources\TenantResource\RelationManagers;

use App\Models\Contract;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ContractsRelationManager extends RelationManager
{
    protected static string $relationship = 'contracts';

    protected static ?string $title = 'Contratos';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('provider')
                    ->label('Proveedor')
                    ->default('yousign')
                    ->required(),
                Forms\Components\TextInput::make('external_id')
                    ->label('ID Externo'),
                Forms\Components\Select::make('status')
                    ->label('Estado')
                    ->options([
                        Contract::STATUS_DRAFT => 'Borrador',
                        Contract::STATUS_SENT => 'Enviado',
                        Contract::STATUS_SIGNED => 'Firmado',
                    ])
                    ->default(Contract::STATUS_DRAFT)
                    ->required(),
                Forms\Components\DateTimePicker::make('signed_at')
                    ->label('Firmado el'),
                Forms\Components\TextInput::make('pdf_url')
                    ->label('URL PDF')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('provider')->label('Proveedor')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('external_id')->label('Referencia')->copyable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Contract::STATUS_SIGNED => 'success',
                        Contract::STATUS_SENT => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('signed_at')->label('Firmado el')->dateTime('d/m/Y H:i')->placeholder('Pendiente'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Registrar contrato'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
