<?php

namespace App\Services\Billing;

use App\Models\Module;
use App\Models\Tenant;
use Illuminate\Support\Str;

class SandboxBillingProvider implements BillingProviderInterface
{
    public function createSubscriptionCheckout(
        Tenant $tenant,
        Module $module,
        string $successUrl,
        string $cancelUrl
    ): array {
        $customerId = $tenant->stripe_customer_id ?: 'cus_sandbox_'.Str::lower(Str::random(14));
        $sessionId = 'cs_test_sandbox_'.Str::lower(Str::random(18));

        if ($tenant->stripe_customer_id !== $customerId) {
            $tenant->update(['stripe_customer_id' => $customerId]);
        }

        return [
            'session_id' => $sessionId,
            'customer_id' => $customerId,
            'checkout_url' => route('onboarding.billing.sandbox', [
                'tenant' => $tenant->slug,
                'session_id' => $sessionId,
                'module' => $module->key,
            ]),
            'sandbox' => true,
        ];
    }

    public function isSandbox(): bool
    {
        return true;
    }
}
