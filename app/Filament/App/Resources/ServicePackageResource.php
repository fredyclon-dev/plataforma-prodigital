<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Filament\App\Resources\ServicePackageResource\Pages;
use App\Models\Module;
use App\Models\ServicePackage;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ServicePackageResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = ServicePackage::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationGroup = 'Presupuestos y Servicios';

    protected static ?string $modelLabel = 'Tarifa / Paquete';

    protected static ?string $pluralModelLabel = 'Tarifas Estimador';

    protected static ?int $navigationSort = 2;

    protected static function requiredModuleKeys(): array
    {
        return Module::QUOTES_MODULE_KEYS;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Paquete de servicio')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('module_key')
                            ->label('Vertical')
                            ->options([
                                Module::KEY_REFORMAS => 'Reformas (/ref)',
                                Module::KEY_LIMPIEZA => 'Limpieza (/lim)',
                            ])
                            ->default(function (): string {
                                $tenant = Filament::getTenant();

                                return ($tenant instanceof Tenant && $tenant->hasActiveModule(Module::KEY_LIMPIEZA) && ! $tenant->hasActiveModule(Module::KEY_REFORMAS))
                                    ? Module::KEY_LIMPIEZA
                                    : Module::KEY_REFORMAS;
                            })
                            ->required(),
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre del servicio')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('unit_type')
                            ->label('Unidad de cálculo')
                            ->options(ServicePackage::UNIT_TYPES)
                            ->required()
                            ->default(ServicePackage::UNIT_M2),
                        Forms\Components\TextInput::make('base_price')
                            ->label('Precio base orientativo (EUR)')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->prefix('EUR'),
                        Forms\Components\Textarea::make('description')
                            ->label('Alcance incluido')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Activo en web pública')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Servicio')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('unit_type')
                    ->label('Unidad')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => ServicePackage::UNIT_TYPES[$state] ?? $state),
                Tables\Columns\TextColumn::make('base_price')->label('Tarifa base')->money('EUR')->sortable(),
                Tables\Columns\IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServicePackages::route('/'),
            'create' => Pages\CreateServicePackage::route('/create'),
            'edit' => Pages\EditServicePackage::route('/{record}/edit'),
        ];
    }
}
