<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TenantResource\Pages;
use App\Filament\Admin\Resources\TenantResource\RelationManagers;
use App\Models\Tenant;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'Plataforma';

    protected static ?string $modelLabel = 'Negocio';

    protected static ?string $pluralModelLabel = 'Negocios (Tenants)';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identidad del negocio')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre comercial')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state, ?Tenant $record): void {
                                if (! $record && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),
                        Forms\Components\TextInput::make('slug')
                            ->label('Slug (URL pública)')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->alphaDash()
                            ->maxLength(120)
                            ->helperText('Ruta pública: /b/{slug}'),
                        Forms\Components\TextInput::make('nif')
                            ->label('NIF / CIF')
                            ->maxLength(32),
                        Forms\Components\TextInput::make('email')
                            ->label('Correo de contacto')
                            ->email()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->label('Teléfono')
                            ->tel()
                            ->maxLength(32),
                        Forms\Components\ColorPicker::make('brand_color')
                            ->label('Color de marca')
                            ->default('#1B4332')
                            ->required(),
                        Forms\Components\FileUpload::make('logo_path')
                            ->label('Logotipo')
                            ->image()
                            ->directory('tenant-logos')
                            ->disk('public')
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Estado y facturación')
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Estado de cuenta')
                            ->options([
                                Tenant::STATUS_PENDING => 'Pendiente',
                                Tenant::STATUS_ACTIVE => 'Activo',
                                Tenant::STATUS_SUSPENDED => 'Suspendido',
                            ])
                            ->required()
                            ->default(Tenant::STATUS_PENDING),
                        Forms\Components\TextInput::make('subscription_status')
                            ->label('Estado suscripción Stripe')
                            ->maxLength(40)
                            ->default('incomplete'),
                        Forms\Components\TextInput::make('stripe_customer_id')
                            ->label('Stripe Customer ID')
                            ->maxLength(255)
                            ->helperText('Nunca se almacena IBAN ni datos de tarjeta.'),
                        Forms\Components\Toggle::make('is_demo')
                            ->label('Negocio de demostración (Panel Ventas)')
                            ->default(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ColorColumn::make('brand_color')
                    ->label('')
                    ->width('24px'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Negocio')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Tenant $record): string => '/b/'.$record->slug),
                Tables\Columns\TextColumn::make('nif')
                    ->label('NIF / CIF')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Correo')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Tenant::STATUS_ACTIVE => 'Activo',
                        Tenant::STATUS_SUSPENDED => 'Suspendido',
                        default => 'Pendiente',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        Tenant::STATUS_ACTIVE => 'success',
                        Tenant::STATUS_SUSPENDED => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('subscription_status')
                    ->label('Suscripción')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'active' => 'success',
                        'past_due', 'canceled' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\IconColumn::make('is_demo')
                    ->label('Demo')
                    ->boolean()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('tenant_modules_count')
                    ->label('Módulos')
                    ->counts('tenantModules')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Alta')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        Tenant::STATUS_PENDING => 'Pendiente',
                        Tenant::STATUS_ACTIVE => 'Activo',
                        Tenant::STATUS_SUSPENDED => 'Suspendido',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('activate')
                    ->label('Activar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Tenant $record): bool => $record->status !== Tenant::STATUS_ACTIVE)
                    ->requiresConfirmation()
                    ->action(function (Tenant $record): void {
                        $record->update(['status' => Tenant::STATUS_ACTIVE]);
                        Notification::make()
                            ->title('Negocio activado')
                            ->body("{$record->name} ha sido activado manualmente.")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('suspend')
                    ->label('Suspender')
                    ->icon('heroicon-o-pause-circle')
                    ->color('danger')
                    ->visible(fn (Tenant $record): bool => $record->status === Tenant::STATUS_ACTIVE)
                    ->requiresConfirmation()
                    ->modalDescription('Se suspenderá el negocio y todos sus módulos activos.')
                    ->action(function (Tenant $record): void {
                        $record->update(['status' => Tenant::STATUS_SUSPENDED]);
                        $record->suspendAllModules();
                        Notification::make()
                            ->title('Negocio suspendido')
                            ->body("{$record->name} y sus módulos han sido suspendidos.")
                            ->warning()
                            ->send();
                    }),
                Tables\Actions\Action::make('public_web')
                    ->label('Web')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Tenant $record): string => $record->primaryPublicUrl(), shouldOpenInNewTab: true),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TenantModulesRelationManager::class,
            RelationManagers\ContractsRelationManager::class,
            RelationManagers\UsersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'edit' => Pages\EditTenant::route('/{record}/edit'),
        ];
    }
}
