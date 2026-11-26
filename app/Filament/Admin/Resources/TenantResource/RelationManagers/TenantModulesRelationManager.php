<?php

namespace App\Filament\Admin\Resources\TenantResource\RelationManagers;

use App\Models\TenantModule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class TenantModulesRelationManager extends RelationManager
{
    protected static string $relationship = 'tenantModules';

    protected static ?string $title = 'Módulos asignados';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('module_id')
                    ->label('Módulo')
                    ->relationship('module', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('status')
                    ->label('Estado')
                    ->options([
                        TenantModule::STATUS_ACTIVE => 'Activo',
                        TenantModule::STATUS_SUSPENDED => 'Suspendido',
                    ])
                    ->default(TenantModule::STATUS_ACTIVE)
                    ->required(),
                Forms\Components\DateTimePicker::make('activated_at')
                    ->label('Activado el')
                    ->default(now()),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('module.name')
                    ->label('Módulo')
                    ->description(fn (TenantModule $record): string => $record->module?->key ?? ''),
                Tables\Columns\TextColumn::make('module.monthly_price')
                    ->label('Cuota')
                    ->money('EUR'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === TenantModule::STATUS_ACTIVE ? 'Activo' : 'Suspendido')
                    ->color(fn (string $state): string => $state === TenantModule::STATUS_ACTIVE ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('activated_at')
                    ->label('Activado el')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Sin activar'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Asignar módulo'),
            ])
            ->actions([
                Tables\Actions\Action::make('activate')
                    ->label('Activar')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->visible(fn (TenantModule $record): bool => ! $record->isActive())
                    ->action(function (TenantModule $record): void {
                        $record->activate();
                        Notification::make()->title('Módulo activado')->success()->send();
                    }),
                Tables\Actions\Action::make('suspend')
                    ->label('Suspender')
                    ->icon('heroicon-o-pause')
                    ->color('danger')
                    ->visible(fn (TenantModule $record): bool => $record->isActive())
                    ->requiresConfirmation()
                    ->action(function (TenantModule $record): void {
                        $record->suspend();
                        Notification::make()->title('Módulo suspendido')->warning()->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
