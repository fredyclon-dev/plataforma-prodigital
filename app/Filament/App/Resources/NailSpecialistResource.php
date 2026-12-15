<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\Concerns\RequiresModule;
use App\Filament\App\Resources\NailSpecialistResource\Pages;
use App\Models\Module;
use App\Models\NailSpecialist;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class NailSpecialistResource extends Resource
{
    use RequiresModule;

    protected static ?string $model = NailSpecialist::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Uñas y Estética';

    protected static ?string $modelLabel = 'Especialista';

    protected static ?string $pluralModelLabel = 'Especialistas';

    protected static ?int $navigationSort = 3;

    protected static function requiredModuleKeys(): array
    {
        return [Module::KEY_NAILS];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos de la especialista')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('specialty')
                            ->label('Especialidad')
                            ->maxLength(255)
                            ->placeholder('Ej. Manicura rusa, gel y diseño'),
                        Forms\Components\FileUpload::make('photo_path')
                            ->label('Fotografía de la especialista')
                            ->image()
                            ->avatar()
                            ->directory('nail-specialist-photos')
                            ->disk('public')
                            ->helperText('Opcional. Se mostrará en el bloque de equipo de tu web pública.')
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Disponible para reservas')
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
                    ->circular()
                    ->defaultImageUrl(''),
                Tables\Columns\TextColumn::make('name')
                    ->label('Especialista')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('specialty')
                    ->label('Especialidad')
                    ->placeholder('General'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),
                Tables\Columns\TextColumn::make('appointments_count')
                    ->label('Citas')
                    ->counts('appointments'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNailSpecialists::route('/'),
            'create' => Pages\CreateNailSpecialist::route('/create'),
            'edit' => Pages\EditNailSpecialist::route('/{record}/edit'),
        ];
    }
}
