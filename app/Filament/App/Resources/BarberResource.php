<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\BarberResource\Pages;
use App\Filament\App\Resources\Concerns\RequiresBarberiaModule;
use App\Models\Barber;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BarberResource extends Resource
{
    use RequiresBarberiaModule;

    protected static ?string $model = Barber::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Barbería';

    protected static ?string $modelLabel = 'Barbero';

    protected static ?string $pluralModelLabel = 'Equipo (Barberos)';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos del profesional')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('specialty')
                            ->label('Especialidad')
                            ->maxLength(255)
                            ->placeholder('Ej. Corte clásico, degradado y navaja'),
                        Forms\Components\FileUpload::make('photo_path')
                            ->label('Fotografía del profesional')
                            ->image()
                            ->avatar()
                            ->directory('barber-photos')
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
                    ->label('Profesional')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('specialty')
                    ->label('Especialidad')
                    ->placeholder('General'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activo')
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
            'index' => Pages\ListBarbers::route('/'),
            'create' => Pages\CreateBarber::route('/create'),
            'edit' => Pages\EditBarber::route('/{record}/edit'),
        ];
    }
}
