<?php

namespace App\Providers\Filament;

use App\Filament\App\Pages\EditTenantProfile;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('app')
            ->path('app')
            ->login()
            ->passwordReset()
            ->brandName('ProDigital')
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->tenant(Tenant::class, slugAttribute: 'slug')
            ->tenantProfile(EditTenantProfile::class)
            ->tenantMenuItems([
                'public-booking' => MenuItem::make()
                    ->label('Ver web de reservas')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(function (): string {
                        $tenant = Filament::getTenant();

                        return $tenant instanceof Tenant
                            ? $tenant->primaryPublicUrl()
                            : '#';
                    }, shouldOpenInNewTab: true),
            ])
            ->colors([
                'primary' => Color::hex('#1B4332'),
                'gray' => Color::Stone,
                'success' => Color::hex('#15803D'),
                'warning' => Color::hex('#B45309'),
                'danger' => Color::hex('#B91C1C'),
            ])
            ->font('Plus Jakarta Sans')
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\\Filament\\App\\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\\Filament\\App\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\\Filament\\App\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
