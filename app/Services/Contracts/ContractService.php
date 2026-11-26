<?php

namespace App\Services\Contracts;

use App\Models\Contract;
use App\Models\Module;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;

class ContractService
{
    public function __construct(
        private readonly ContractProviderInterface $provider,
    ) {}

    public function initiateForTenant(Tenant $tenant, User $signer, Module $module): Contract
    {
        $result = $this->provider->createSignatureRequest($tenant, $signer, $module);

        return TenantContext::runFor($tenant, function () use ($tenant, $result): Contract {
            return Contract::create([
                'tenant_id' => $tenant->getKey(),
                'provider' => $result['provider'],
                'external_id' => $result['external_id'],
                'status' => $result['status'],
                'pdf_url' => $result['pdf_url'],
            ]);
        });
    }

    public function complete(Contract $contract): Contract
    {
        $result = $this->provider->completeSignature($contract);

        $contract->update([
            'status' => $result['status'],
            'signed_at' => $result['signed_at'],
            'pdf_url' => $result['pdf_url'],
        ]);

        return $contract->fresh();
    }

    public function isSandbox(): bool
    {
        return $this->provider->isSandbox();
    }
}
