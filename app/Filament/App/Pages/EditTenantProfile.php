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
                            ->helperText('Se aplica en botones y acentos de tu web pública.'),
                        Forms\Components\FileUpload::make('logo_path')
                            ->label('Logotipo')
                            ->image()
                            ->directory('tenant-logos')
                            ->disk('public')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Portada y galería de la web pública')
                    ->description('Personaliza el titular, la imagen principal y los trabajos mostrados en tu web de reservas.')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('hero_title')
                            ->label('Titular de portada')
                            ->maxLength(160)
                            ->placeholder('Ej. El arte del corte clásico y la barba ritual en Palma')
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('hero_subtitle')
                            ->label('Texto de bienvenida')
                            ->rows(3)
                            ->maxLength(500)
                            ->placeholder('Describe tu estilo, experiencia y rapidez para reservar turno online.')
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('hero_image_path')
                            ->label('Imagen principal de portada')
                            ->image()
                            ->directory('tenant-heroes')
                            ->disk('public')
                            ->helperText('Opcional. Si no subes imagen, la portada mostrará un fondo limpio con tu color de marca.')
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('gallery_images')
                            ->label('Galería de trabajos')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->maxFiles(6)
                            ->panelLayout('grid')
                            ->imagePreviewHeight('120')
                            ->directory('tenant-galleries')
                            ->disk('public')
                            ->helperText('Opcional (máx. 6 fotos). Si no hay imágenes, el bloque de galería permanece oculto.')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Contacto, dirección y horario')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('whatsapp_phone')
                            ->label('Teléfono WhatsApp')
                            ->tel()
                            ->maxLength(32)
                            ->placeholder('Ej. 600 123 456')
                            ->helperText('Si se deja vacío, se usará el teléfono público del negocio.'),
                        Forms\Components\TextInput::make('opening_hours')
                            ->label('Horario de apertura')
                            ->maxLength(160)
                            ->placeholder('Ej. Lun–Sáb · 09:30 – 13:30 · 16:00 – 20:00'),
                        Forms\Components\TextInput::make('address')
                            ->label('Dirección física')
                            ->maxLength(255)
                            ->placeholder('Ej. Av. Jaume III, 24 · Palma de Mallorca')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
