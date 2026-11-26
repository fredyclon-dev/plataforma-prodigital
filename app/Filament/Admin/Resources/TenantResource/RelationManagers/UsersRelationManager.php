<?php

namespace App\Filament\Admin\Resources\TenantResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $title = 'Usuarios del negocio';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')->label('Nombre')->required(),
                Forms\Components\TextInput::make('email')->label('Correo')->email()->required(),
                Forms\Components\Select::make('role')
                    ->label('Rol')
                    ->options([
                        'owner' => 'Propietario',
                        'staff' => 'Equipo',
                    ])
                    ->default('owner')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nombre')->searchable(),
                Tables\Columns\TextColumn::make('email')->label('Correo')->searchable(),
                Tables\Columns\TextColumn::make('pivot.role')
                    ->label('Rol')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === 'owner' ? 'Propietario' : 'Equipo')
                    ->color(fn (?string $state): string => $state === 'owner' ? 'primary' : 'gray'),
            ])
            ->headerActions([
                Tables\Actions\AttachAction::make()
                    ->preloadRecordSelect()
                    ->form(fn (Tables\Actions\AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Forms\Components\Select::make('role')
                            ->label('Rol')
                            ->options([
                                'owner' => 'Propietario',
                                'staff' => 'Equipo',
                            ])
                            ->default('owner')
                            ->required(),
                    ]),
            ])
            ->actions([
                Tables\Actions\DetachAction::make(),
            ]);
    }
}
