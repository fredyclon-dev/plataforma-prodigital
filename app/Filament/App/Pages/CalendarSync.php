<?php

namespace App\Filament\App\Pages;

use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class CalendarSync extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calendar';

    protected static ?string $navigationGroup = 'Clientes y Agenda';

    protected static ?string $navigationLabel = 'Sincronizar Calendario';

    protected static ?string $title = 'Sincronizar Calendario (.ics)';

    protected static ?int $navigationSort = 20;

    protected static string $view = 'filament.app.pages.calendar-sync';

    public string $feedUrl = '';

    public function mount(): void
    {
        $this->refreshFeedUrl();
    }

    public function regenerateToken(): void
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Tenant) {
            return;
        }

        $tenant->regenerateCalendarToken();
        $this->refreshFeedUrl();

        Notification::make()
            ->title('Token regenerado')
            ->body('El enlace anterior ha quedado revocado inmediatamente.')
            ->success()
            ->send();
    }

    protected function refreshFeedUrl(): void
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Tenant) {
            $this->feedUrl = '';

            return;
        }

        $token = $tenant->ensureCalendarToken();
        $this->feedUrl = route('calendar.feed', [
            'tenant' => $tenant->slug,
            'calendar_token' => $token,
        ]);
    }
}
