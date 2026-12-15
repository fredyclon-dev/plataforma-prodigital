<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Filament\App\Resources\PortfolioProjectResource\Pages;
use App\Models\Module;
use App\Models\PortfolioProject;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PortfolioProjectResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = PortfolioProject::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Presupuestos y Servicios';

    protected static ?string $modelLabel = 'Proyecto Realizado';

    protected static ?string $pluralModelLabel = 'Proyectos y Trabajos';

    protected static ?int $navigationSort = 3;

    protected static function requiredModuleKeys(): array
    {
        return Module::QUOTES_MODULE_KEYS;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Trabajo ejecutado')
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
                        Forms\Components\TextInput::make('title')
                            ->label('Título del proyecto')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('location')
                            ->label('Ubicación (Mallorca)')
                            ->maxLength(120)
                            ->placeholder('Ej. Palma · Santa Catalina'),
                        Forms\Components\TextInput::make('completion_days')
                            ->label('Plazo de ejecución (días)')
                            ->numeric()
                            ->minValue(1)
                            ->suffix('días'),
                        Forms\Components\Textarea::make('summary')
                            ->label('Resumen técnico')
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('photo_path')
                            ->label('Fotografía del proyecto')
                            ->image()
                            ->directory('portfolio-projects')
                            ->disk('public')
                            ->helperText('Opcional. Se mostrará en la galería de trabajos realizados de tu web pública.')
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_featured')
                            ->label('Destacado en portada')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('photo_path')
                    ->label('')
                    ->disk('public')
                    ->square()
                    ->defaultImageUrl(''),
                Tables\Columns\TextColumn::make('title')->label('Proyecto')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('location')->label('Zona')->placeholder('-'),
                Tables\Columns\TextColumn::make('completion_days')->label('Plazo')->suffix(' días')->placeholder('-'),
                Tables\Columns\IconColumn::make('is_featured')->label('Destacado')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPortfolioProjects::route('/'),
            'create' => Pages\CreatePortfolioProject::route('/create'),
            'edit' => Pages\EditPortfolioProject::route('/{record}/edit'),
        ];
    }
}
