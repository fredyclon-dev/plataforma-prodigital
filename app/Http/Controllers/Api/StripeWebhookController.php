<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Billing\StripeWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, StripeWebhookService $webhookService): JsonResponse
    {
        $payload = $request->getContent();
        $signatureHeader = (string) $request->header('Stripe-Signature', '');

        if ($signatureHeader === '') {
            return response()->json([
                'error' => 'Cabecera Stripe-Signature ausente.',
            ], 400);
        }

        try {
            $event = $webhookService->verifySignature($payload, $signatureHeader);
        } catch (SignatureVerificationException|UnexpectedValueException $e) {
            return response()->json([
                'error' => 'Firma de webhook inválida.',
                'detail' => app()->isLocal() ? $e->getMessage() : null,
            ], 400);
        }

        $result = $webhookService->handleEvent($event);

        return response()->json([
            'received' => true,
            'result' => $result,
        ], 200);
    }
}
