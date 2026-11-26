<?php

namespace App\Services\Contracts;

use App\Models\Contract;
use App\Models\Module;
use App\Models\Tenant;
use App\Models\User;

interface ContractProviderInterface
{
    /**
     * Create a signature request for the tenant and return metadata.
     *
     * @return array{provider: string, external_id: string, status: string, signing_url: string, pdf_url: ?string}
     */
    public function createSignatureRequest(Tenant $tenant, User $signer, Module $module): array;

    /**
     * Mark or verify a contract as signed (used directly in sandbox or via webhook/sync in live mode).
     *
     * @return array{status: string, signed_at: \Illuminate\Support\Carbon, pdf_url: ?string}
     */
    public function completeSignature(Contract $contract): array;

    public function isSandbox(): bool;
}
