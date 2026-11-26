<?php

namespace App\Services\Contracts;

use App\Models\Contract;
use App\Models\Module;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Str;

class SandboxContractProvider implements ContractProviderInterface
{
    public function createSignatureRequest(Tenant $tenant, User $signer, Module $module): array
    {
        $externalId = 'ys_sandbox_'.Str::lower(Str::random(16));

        return [
            'provider' => 'yousign',
            'external_id' => $externalId,
            'status' => Contract::STATUS_SENT,
            'signing_url' => route('onboarding.contract.show', ['tenant' => $tenant->slug]),
            'pdf_url' => null,
        ];
    }

    public function completeSignature(Contract $contract): array
    {
        return [
            'status' => Contract::STATUS_SIGNED,
            'signed_at' => now(),
            'pdf_url' => url("/storage/contracts/{$contract->external_id}.pdf"),
        ];
    }

    public function isSandbox(): bool
    {
        return true;
    }
}
