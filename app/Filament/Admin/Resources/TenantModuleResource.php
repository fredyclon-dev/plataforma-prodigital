<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TenantModuleResource\Pages;
use App\Models\TenantModule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class TenantModuleResource extends Resource
{
    protected static ?string $model = TenantModule::class;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationGroup = 'Plataforma';

    protected static ?string $modelLabel = 'Suscripción de Módulo';

    protected static ?string $pluralModelLabel = 'Módulos por Negocio';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Asignación de módulo')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('tenant_id')
                            ->label('Negocio')
                            ->relationship('tenant', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('module_id')
                            ->label('Módulo')
                            ->relationship('module', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->unique(
                                table: TenantModule::class,
                                column: 'module_id',
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Forms\Get $get): Unique => $rule->where('tenant_id', $get('tenant_id'))
                            )
                            ->validationMessages([
                                'unique' => 'Este negocio ya tiene asignado este módulo.',
                            ]),
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options([
                                TenantModule::STATUS_ACTIVE => 'Activo',
                                TenantModule::STATUS_SUSPENDED => 'Suspendido',
                            ])
                            ->required()
                            ->default(TenantModule::STATUS_ACTIVE),
                        Forms\Components\DateTimePicker::make('activated_at')
                            ->label('Fecha de activación'),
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
                Tables\Columns\TextColumn::make('module.name')
                    ->label('Módulo')
                    ->description(fn (TenantModule $record): string => $record->module?->key ?? '')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === TenantModule::STATUS_ACTIVE ? 'Activo' : 'Suspendido')
                    ->color(fn (string $state): string => $state === TenantModule::STATUS_ACTIVE ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('activated_at')
                    ->label('Activado el')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Sin activar')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        TenantModule::STATUS_ACTIVE => 'Activo',
                        TenantModule::STATUS_SUSPENDED => 'Suspendido',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('activate')
                    ->label('Activar')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->visible(fn (TenantModule $record): bool => ! $record->isActive())
                    ->action(function (TenantModule $record): void {
                        $record->activate();
                        Notification::make()
                            ->title('Módulo activado')
                            ->body("Se ha activado {$record->module->name} para {$record->tenant->name}.")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('suspend')
                    ->label('Suspender')
                    ->icon('heroicon-o-pause')
                    ->color('danger')
                    ->visible(fn (TenantModule $record): bool => $record->isActive())
                    ->requiresConfirmation()
                    ->action(function (TenantModule $record): void {
                        $record->suspend();
                        Notification::make()
                            ->title('Módulo suspendido')
                            ->body("Se ha suspendido {$record->module->name} para {$record->tenant->name}.")
                            ->warning()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenantModules::route('/'),
            'create' => Pages\CreateTenantModule::route('/create'),
            'edit' => Pages\EditTenantModule::route('/{record}/edit'),
        ];
    }
}
