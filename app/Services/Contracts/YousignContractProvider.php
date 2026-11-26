<?php

namespace App\Services\Contracts;

use App\Models\Contract;
use App\Models\Module;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class YousignContractProvider implements ContractProviderInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $apiUrl,
    ) {}

    public function createSignatureRequest(Tenant $tenant, User $signer, Module $module): array
    {
        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->post(rtrim($this->apiUrl, '/').'/signature_requests', [
                'name' => "Contrato SaaS ProDigital - {$tenant->name} ({$module->name})",
                'delivery_mode' => 'none',
                'timezone' => 'Europe/Madrid',
                'external_id' => "tenant-{$tenant->getKey()}",
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Error al crear solicitud de firma en Yousign: '.$response->body());
        }

        $data = $response->json();
        $requestId = (string) ($data['id'] ?? '');

        return [
            'provider' => 'yousign',
            'external_id' => $requestId,
            'status' => Contract::STATUS_SENT,
            'signing_url' => (string) ($data['signers'][0]['signature_link'] ?? route('onboarding.contract.show', ['tenant' => $tenant->slug])),
            'pdf_url' => null,
        ];
    }

    public function completeSignature(Contract $contract): array
    {
        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->get(rtrim($this->apiUrl, '/').'/signature_requests/'.$contract->external_id);

        if ($response->failed()) {
            throw new RuntimeException('No se pudo consultar el estado de firma en Yousign.');
        }

        $data = $response->json();
        $isDone = ($data['status'] ?? null) === 'done';

        if (! $isDone) {
            throw new RuntimeException('El contrato aún no consta como firmado en Yousign.');
        }

        return [
            'status' => Contract::STATUS_SIGNED,
            'signed_at' => now(),
            'pdf_url' => rtrim($this->apiUrl, '/')."/signature_requests/{$contract->external_id}/documents/download",
        ];
    }

    public function isSandbox(): bool
    {
        return false;
    }
}
