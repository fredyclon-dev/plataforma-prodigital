<?php

namespace App\Services\Catalog;

use App\Mail\NewCatalogOrderMail;
use App\Models\CatalogOrder;
use App\Models\Tenant;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class CatalogOrderNotificationService
{
    public function notifyNewOrder(Tenant $tenant, CatalogOrder $order): void
    {
        $order->loadMissing(['items', 'customer']);

        $panelUrl = route('filament.app.resources.catalog-orders.edit', [
            'tenant' => $tenant->slug,
            'record' => $order->getKey(),
        ]);

        // 1. Notificación en base de datos solo a los usuarios de este negocio
        $recipients = $tenant->users()->get();

        if ($recipients->isNotEmpty()) {
            $totalFormatted = number_format((float) $order->total, 2, ',', '.');
            $body = sprintf(
                'Total: %s € · %s · Cliente: %s',
                $totalFormatted,
                $order->fulfilmentLabel(),
                $order->customer?->name ?? 'Cliente'
            );

            Notification::make()
                ->title("Nuevo pedido {$order->order_code}")
                ->body($body)
                ->icon('heroicon-o-shopping-bag')
                ->success()
                ->actions([
                    Action::make('view')
                        ->label('Ver pedido')
                        ->url($panelUrl)
                        ->markAsRead(),
                ])
                ->sendToDatabase($recipients);
        }

        // 2. Correo al email del negocio; si falla o MAIL_MAILER=log, nunca bloquea el pedido
        $businessEmail = trim((string) ($tenant->email ?? ''));
        if ($businessEmail === '') {
            return;
        }

        try {
            Mail::to($businessEmail)->send(new NewCatalogOrderMail($tenant, $order, $panelUrl));
        } catch (Throwable $e) {
            Log::warning('No se pudo enviar el correo de aviso de pedido nuevo.', [
                'tenant_id' => $tenant->getKey(),
                'order_code' => $order->order_code,
                'recipient' => $businessEmail,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
