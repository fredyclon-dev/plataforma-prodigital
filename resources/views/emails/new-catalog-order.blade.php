<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Nuevo pedido {{ $order->order_code }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5; margin: 0; padding: 24px; background-color: #f8fafc;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
        <p style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.1em; color: #64748b; margin: 0 0 6px;">
            {{ $tenant->name }}
        </p>
        <h1 style="font-size: 20px; margin: 0 0 12px; color: #0f172a;">
            Nuevo pedido recibido: {{ $order->order_code }}
        </h1>
        <p style="margin: 0 0 16px; font-size: 14px;">
            <strong>Cliente:</strong> {{ $order->customer?->name ?? 'Cliente' }} ({{ $order->customer?->phone ?? '-' }})<br>
            <strong>Forma de entrega:</strong> {{ $order->fulfilmentLabel() }}<br>
            @if ($order->delivery_zone)
                <strong>Dirección / Zona:</strong> {{ $order->delivery_zone }}<br>
            @endif
            <strong>Franja:</strong> {{ $order->delivery_slot }}<br>
            <strong>Forma de pago:</strong> {{ $order->paymentMethodLabel() }}
        </p>

        <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 14px;">
            <thead>
                <tr style="border-bottom: 1px solid #e2e8f0; text-align: left;">
                    <th style="padding: 8px 0;">Producto</th>
                    <th style="padding: 8px 0; text-align: center;">Uds</th>
                    <th style="padding: 8px 0; text-align: right;">Importe</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 8px 0;">{{ $item->product_name }}</td>
                        <td style="padding: 8px 0; text-align: center;">{{ $item->quantity }}</td>
                        <td style="padding: 8px 0; text-align: right;">{{ number_format((float) $item->line_total, 2, ',', '.') }} €</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p style="font-size: 14px; text-align: right; margin: 12px 0;">
            Subtotal: {{ number_format((float) $order->subtotal, 2, ',', '.') }} €<br>
            Gastos de envío: {{ (float) $order->delivery_fee > 0 ? number_format((float) $order->delivery_fee, 2, ',', '.') . ' €' : 'Gratis' }}<br>
            <strong style="font-size: 16px;">Total: {{ number_format((float) $order->total, 2, ',', '.') }} €</strong>
        </p>

        @if ($order->notes)
            <p style="font-size: 13px; color: #475569; background: #f8fafc; padding: 10px 12px; border-radius: 8px;">
                <strong>Observaciones:</strong> {{ $order->notes }}
            </p>
        @endif

        <p style="margin: 24px 0 0;">
            <a href="{{ $panelUrl }}" style="display: inline-block; background: #1B4332; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-size: 14px; font-weight: bold;">
                Ver pedido en el panel
            </a>
        </p>
    </div>
</body>
</html>
