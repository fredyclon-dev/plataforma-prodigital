<?php

namespace App\Filament\App\Pages;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Tenancy\EditTenantProfile as BaseEditTenantProfile;

class EditTenantProfile extends BaseEditTenantProfile
{
    public static function getLabel(): string
    {
        return 'Perfil del negocio';
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identidad y marca')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre comercial')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->label('Teléfono público')
                            ->tel()
                            ->maxLength(32),
                        Forms\Components\TextInput::make('email')
                            ->label('Correo de contacto')
                            ->email()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\ColorPicker::make('brand_color')
                            ->label('Color de marca')
                            ->required()
                            ->helperText('Se aplica en tu web pública de reservas.'),
                        Forms\Components\FileUpload::make('logo_path')
                            ->label('Logotipo')
                            ->image()
                            ->directory('tenant-logos')
                            ->disk('public')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
