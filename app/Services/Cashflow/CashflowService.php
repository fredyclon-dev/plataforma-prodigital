<?php

namespace App\Services\Cashflow;

use App\Models\Appointment;
use App\Models\CashflowMovement;
use App\Models\CatalogOrder;
use App\Models\CourtBooking;
use App\Models\Module;
use App\Models\NailAppointment;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\Carbon;

class CashflowService
{
    /**
     * Record an idempotent income movement for a completed barberia appointment.
     */
    public function recordFromBarberAppointment(
        Appointment $appointment,
        string $paymentMethod = CashflowMovement::METHOD_CARD
    ): ?CashflowMovement {
        $tenant = $appointment->tenant ?? Tenant::find($appointment->tenant_id);
        if (! $tenant || ! $tenant->hasActiveModule(Module::KEY_TESORERIA)) {
            return null;
        }

        return TenantContext::runFor($tenant, function () use ($tenant, $appointment, $paymentMethod): ?CashflowMovement {
            $appointment->loadMissing('service');
            $amount = (float) ($appointment->service?->price ?? 0);
            if ($amount <= 0) {
                return null;
            }

            return CashflowMovement::firstOrCreate(
                [
                    'tenant_id' => $tenant->getKey(),
                    'source_type' => 'appointment',
                    'source_id' => $appointment->getKey(),
                ],
                [
                    'type' => CashflowMovement::TYPE_INCOME,
                    'category' => 'Servicios',
                    'concept' => sprintf('Cita %s · %s', $appointment->booking_code, $appointment->service?->name ?? 'Barbería'),
                    'amount' => $amount,
                    'movement_date' => $appointment->date?->format('Y-m-d') ?? today()->format('Y-m-d'),
                    'payment_method' => $paymentMethod,
                    'notes' => 'Registrado automáticamente desde cita completada.',
                ]
            );
        });
    }

    /**
     * Record an idempotent income movement for a completed nails appointment.
     */
    public function recordFromNailAppointment(
        NailAppointment $appointment,
        string $paymentMethod = CashflowMovement::METHOD_CARD
    ): ?CashflowMovement {
        $tenant = $appointment->tenant ?? Tenant::find($appointment->tenant_id);
        if (! $tenant || ! $tenant->hasActiveModule(Module::KEY_TESORERIA)) {
            return null;
        }

        return TenantContext::runFor($tenant, function () use ($tenant, $appointment, $paymentMethod): ?CashflowMovement {
            $appointment->loadMissing('service');
            $amount = (float) ($appointment->service?->price ?? 0);
            if ($amount <= 0) {
                return null;
            }

            return CashflowMovement::firstOrCreate(
                [
                    'tenant_id' => $tenant->getKey(),
                    'source_type' => 'nail_appointment',
                    'source_id' => $appointment->getKey(),
                ],
                [
                    'type' => CashflowMovement::TYPE_INCOME,
                    'category' => 'Servicios',
                    'concept' => sprintf('Tratamiento %s · %s', $appointment->booking_code, $appointment->service?->name ?? 'Estética'),
                    'amount' => $amount,
                    'movement_date' => $appointment->date?->format('Y-m-d') ?? today()->format('Y-m-d'),
                    'payment_method' => $paymentMethod,
                    'notes' => 'Registrado automáticamente desde cita de estética completada.',
                ]
            );
        });
    }

    /**
     * Record an idempotent income movement for a completed court booking.
     */
    public function recordFromCourtBooking(
        CourtBooking $booking,
        string $paymentMethod = CashflowMovement::METHOD_CARD
    ): ?CashflowMovement {
        $tenant = $booking->tenant ?? Tenant::find($booking->tenant_id);
        if (! $tenant || ! $tenant->hasActiveModule(Module::KEY_TESORERIA)) {
            return null;
        }

        return TenantContext::runFor($tenant, function () use ($tenant, $booking, $paymentMethod): ?CashflowMovement {
            $booking->loadMissing('court');
            $amount = (float) $booking->total_price;
            if ($amount <= 0) {
                return null;
            }

            return CashflowMovement::firstOrCreate(
                [
                    'tenant_id' => $tenant->getKey(),
                    'source_type' => 'court_booking',
                    'source_id' => $booking->getKey(),
                ],
                [
                    'type' => CashflowMovement::TYPE_INCOME,
                    'category' => 'Servicios',
                    'concept' => sprintf('Reserva %s · %s', $booking->booking_code, $booking->court?->name ?? 'Pista'),
                    'amount' => $amount,
                    'movement_date' => $booking->date?->format('Y-m-d') ?? today()->format('Y-m-d'),
                    'payment_method' => $paymentMethod,
                    'notes' => 'Registrado automáticamente desde reserva de pista completada.',
                ]
            );
        });
    }

    /**
     * Record an idempotent income movement for a delivered catalog order.
     */
    public function recordFromCatalogOrder(
        CatalogOrder $order,
        string $paymentMethod = CashflowMovement::METHOD_TRANSFER
    ): ?CashflowMovement {
        $tenant = $order->tenant ?? Tenant::find($order->tenant_id);
        if (! $tenant || ! $tenant->hasActiveModule(Module::KEY_TESORERIA)) {
            return null;
        }

        $amount = (float) $order->total;
        if ($amount <= 0) {
            return null;
        }

        return TenantContext::runFor($tenant, function () use ($tenant, $order, $amount, $paymentMethod): CashflowMovement {
            return CashflowMovement::firstOrCreate(
                [
                    'tenant_id' => $tenant->getKey(),
                    'source_type' => 'catalog_order',
                    'source_id' => $order->getKey(),
                ],
                [
                    'type' => CashflowMovement::TYPE_INCOME,
                    'category' => 'Pedidos',
                    'concept' => sprintf('Pedido %s (%s)', $order->order_code, $order->delivery_zone),
                    'amount' => $amount,
                    'movement_date' => today()->format('Y-m-d'),
                    'payment_method' => $paymentMethod,
                    'notes' => 'Registrado automáticamente desde pedido entregado.',
                ]
            );
        });
    }

    /**
     * Compute monthly income, expense, and net balance strictly scoped to the tenant.
     *
     * @return array{income: float, expense: float, net: float, count: int}
     */
    public function monthlySummary(Tenant $tenant, ?Carbon $month = null): array
    {
        $reference = ($month ?? now())->copy();
        $start = $reference->copy()->startOfMonth()->format('Y-m-d');
        $end = $reference->copy()->endOfMonth()->format('Y-m-d');

        return TenantContext::runFor($tenant, function () use ($start, $end): array {
            $movements = CashflowMovement::query()
                ->whereBetween('movement_date', [$start, $end])
                ->get(['type', 'amount']);

            $income = (float) $movements->where('type', CashflowMovement::TYPE_INCOME)->sum('amount');
            $expense = (float) $movements->where('type', CashflowMovement::TYPE_EXPENSE)->sum('amount');

            return [
                'income' => round($income, 2),
                'expense' => round($expense, 2),
                'net' => round($income - $expense, 2),
                'count' => $movements->count(),
            ];
        });
    }

    /**
     * Generate a UTF-8 with BOM CSV export (Excel-Spain compatible, semicolon delimited), strictly scoped to $tenant.
     *
     * @param  array{from?: ?string, to?: ?string, type?: ?string, payment_method?: ?string}  $filters
     */
    public function exportCsv(Tenant $tenant, array $filters = []): string
    {
        $movements = TenantContext::runFor($tenant, function () use ($filters) {
            return CashflowMovement::query()
                ->when(! empty($filters['from']), fn ($q) => $q->whereDate('movement_date', '>=', $filters['from']))
                ->when(! empty($filters['to']), fn ($q) => $q->whereDate('movement_date', '<=', $filters['to']))
                ->when(! empty($filters['type']), fn ($q) => $q->where('type', $filters['type']))
                ->when(! empty($filters['payment_method']), fn ($q) => $q->where('payment_method', $filters['payment_method']))
                ->orderByDesc('movement_date')
                ->orderByDesc('id')
                ->get();
        });

        $handle = fopen('php://temp', 'r+');
        // UTF-8 BOM so Microsoft Excel in Spain opens accents and EUR cleanly
        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, [
            'Fecha',
            'Tipo',
            'Categoría',
            'Concepto',
            'Método de pago',
            'Importe (EUR)',
            'Origen',
            'Notas',
        ], ';');

        foreach ($movements as $m) {
            $signedAmount = $m->type === CashflowMovement::TYPE_EXPENSE
                ? -abs((float) $m->amount)
                : abs((float) $m->amount);

            fputcsv($handle, [
                $m->movement_date?->format('d/m/Y') ?? '',
                CashflowMovement::TYPES[$m->type] ?? $m->type,
                $m->category,
                $m->concept,
                CashflowMovement::PAYMENT_METHODS[$m->payment_method] ?? $m->payment_method,
                number_format($signedAmount, 2, ',', ''),
                $m->source_type ? "{$m->source_type}#{$m->source_id}" : 'manual',
                (string) ($m->notes ?? ''),
            ], ';');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
