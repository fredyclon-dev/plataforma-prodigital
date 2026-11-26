<?php

namespace App\Filament\App\Pages;

use App\Models\Module;
use App\Models\Tenant;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Filament\Facades\Filament;
use Filament\Pages\Page;

class RestaurantMenuQr extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-qr-code';

    protected static ?string $navigationGroup = 'Restaurante';

    protected static ?string $navigationLabel = 'QR Carta Imprimible';

    protected static ?string $title = 'Código QR de Carta Digital';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.app.pages.restaurant-menu-qr';

    public string $menuUrl = '';

    public string $qrSvg = '';

    public string $tenantName = '';

    public static function shouldRegisterNavigation(): bool
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Tenant && $tenant->hasActiveModule(Module::KEY_RESTAURANTE);
    }

    public static function canAccess(): bool
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Tenant && $tenant->hasActiveModule(Module::KEY_RESTAURANTE);
    }

    public function mount(): void
    {
        $tenant = Filament::getTenant();
        if (! $tenant instanceof Tenant) {
            return;
        }

        $this->tenantName = $tenant->name;
        $this->menuUrl = route('public.restaurante.show', ['tenant' => $tenant->slug]);

        if (class_exists(Writer::class)) {
            $renderer = new ImageRenderer(
                new RendererStyle(240, 2),
                new SvgImageBackEnd()
            );
            $writer = new Writer($renderer);
            $this->qrSvg = $writer->writeString($this->menuUrl);
        }
    }
}
