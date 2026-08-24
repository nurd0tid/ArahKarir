<?php

namespace App\Http\Controllers\Api\V1\Commerce;

use App\Actions\Commerce\ProcessPaymentWebhook;
use App\Exceptions\InvalidPaymentWebhookException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, ProcessPaymentWebhook $process, ApiResponse $api): JsonResponse
    {
        try {
            $result = $process->execute(
                $request->getContent(),
                $request->header('X-Payment-Signature') ?? $request->header('X-Sandbox-Signature'),
            );
        } catch (InvalidPaymentWebhookException $exception) {
            return $api->error($request, 'PAYMENT_WEBHOOK_INVALID', 'Webhook pembayaran ditolak.', $exception->httpStatus);
        }

        return $api->success($request, 'PAYMENT_CONFIRMED', $result->duplicate ? 'Event pembayaran sudah diproses.' : 'Event pembayaran diproses.', ['duplicate' => $result->duplicate, 'status' => $result->status]);
    }
}
