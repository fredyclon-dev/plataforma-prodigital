<?php

namespace App\Services\Billing;

use App\Models\Module;
use App\Models\Tenant;

class BillingService
{
    public function __construct(
        private readonly BillingProviderInterface $provider,
    ) {}

    /**
     * @return array{session_id: string, customer_id: string, checkout_url: string, sandbox: bool}
     */
    public function createCheckout(Tenant $tenant, Module $module): array
    {
        $successUrl = url('/app/'.$tenant->slug);
        $cancelUrl = route('onboarding.billing.show', ['tenant' => $tenant->slug]);

        return $this->provider->createSubscriptionCheckout($tenant, $module, $successUrl, $cancelUrl);
    }

    public function isSandbox(): bool
    {
        return $this->provider->isSandbox();
    }
}
