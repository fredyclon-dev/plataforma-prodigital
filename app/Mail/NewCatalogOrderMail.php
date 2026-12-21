<?php

namespace App\Mail;

use App\Models\CatalogOrder;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewCatalogOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Tenant $tenant,
        public CatalogOrder $order,
        public string $panelUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf('Nuevo pedido %s · %s', $this->order->order_code, $this->tenant->name),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-catalog-order',
        );
    }
}
