<?php

namespace App\Services\Billing;

use App\Models\Module;
use App\Models\Tenant;

interface BillingProviderInterface
{
    /**
     * Create a subscription checkout session supporting SEPA Direct Debit and Card.
     * Never stores IBAN or card numbers in MySQL.
     *
     * @return array{session_id: string, customer_id: string, checkout_url: string, sandbox: bool}
     */
    public function createSubscriptionCheckout(
        Tenant $tenant,
        Module $module,
        string $successUrl,
        string $cancelUrl
    ): array;

    public function isSandbox(): bool;
}
