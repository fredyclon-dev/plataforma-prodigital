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
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Enlace público de reservas, QR descargable y flyer imprimible para el negocio.
 */
class BookingLinkQr extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-qr-code';

    protected static ?string $navigationGroup = 'Clientes y Agenda';

    protected static ?string $navigationLabel = 'Enlace de reservas y QR';

    protected static ?string $title = 'Enlace de reservas, QR y flyer';

    protected static ?int $navigationSort = 22;

    protected static string $view = 'filament.app.pages.booking-link-qr';

    /** Módulo de reservas activo => ruta pública de su web de reservas. */
    private const PUBLIC_ROUTES = [
        Module::KEY_BARBERIA => 'public.booking.show',
        Module::KEY_NAILS => 'public.nails.show',
        Module::KEY_PISTAS => 'public.pistas.show',
        Module::KEY_RESTAURANTE => 'public.restaurante.show',
    ];

    public string $bookingUrl = '';

    public string $qrSvg = '';

    public string $tenantName = '';

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Tenant && $tenant->hasAnyActiveModule(Module::BOOKING_MODULE_KEYS);
    }

    public function mount(): void
    {
        $tenant = Filament::getTenant();
        if (! $tenant instanceof Tenant) {
            return;
        }

        $this->tenantName = $tenant->name;
        $this->bookingUrl = $this->resolveBookingUrl($tenant);

        if ($this->bookingUrl === '') {
            return;
        }

        // Tamaño grande para que la descarga en PNG tenga buena resolución.
        $renderer = new ImageRenderer(new RendererStyle(1024, 4), new SvgImageBackEnd());
        $this->qrSvg = (new Writer($renderer))->writeString($this->bookingUrl);
    }

    public function downloadSvg(): ?StreamedResponse
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Tenant || ! $tenant->hasAnyActiveModule(Module::BOOKING_MODULE_KEYS)) {
            abort(403);
        }

        $url = $this->resolveBookingUrl($tenant);

        if ($url === '') {
            return null;
        }

        $renderer = new ImageRenderer(new RendererStyle(1024, 4), new SvgImageBackEnd());
        $svg = (new Writer($renderer))->writeString($url);

        return response()->streamDownload(
            static function () use ($svg): void {
                echo $svg;
            },
            "qr-reservas-{$tenant->slug}.svg",
            ['Content-Type' => 'image/svg+xml; charset=utf-8']
        );
    }

    private function resolveBookingUrl(Tenant $tenant): string
    {
        foreach (self::PUBLIC_ROUTES as $moduleKey => $routeName) {
            if ($tenant->hasActiveModule($moduleKey)) {
                return route($routeName, ['tenant' => $tenant->slug]);
            }
        }

        return '';
    }
}
