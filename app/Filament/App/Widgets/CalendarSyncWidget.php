<?php

namespace App\Filament\App\Widgets;

use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;

class CalendarSyncWidget extends Widget
{
    protected static string $view = 'filament.app.widgets.calendar-sync-widget';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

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
            ->title('Token de calendario regenerado')
            ->body('La URL anterior ha sido revocada de inmediato. Actualiza la suscripción en tu calendario.')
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
