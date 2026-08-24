<?php

namespace App\Http\Controllers\Api\V1\Commerce;

use App\Actions\Commerce\CreateOrder;
use App\Actions\Commerce\CreatePayment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Commerce\CreateOrderRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OrderController extends Controller
{
    public function store(CreateOrderRequest $request, CreateOrder $orders, ApiResponse $api): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $order = $orders->execute($user, $request->string('plan_id')->toString(), $request->string('idempotency_key')->toString());

        return $api->success($request, 'ORDER_CREATED', 'Order berhasil dibuat.', ['order' => $this->orderData($order)], 201);
    }

    public function payment(Request $request, Order $order, CreatePayment $payments, ApiResponse $api): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $payment = $payments->execute($user, $order);

        return $api->success($request, 'PAYMENT_SESSION_CREATED', 'Sesi pembayaran berhasil dibuat.', ['payment' => ['id' => $payment->public_id, 'provider' => $payment->provider, 'status' => $payment->statusValue()->value, 'checkout_reference' => $payment->checkout_reference]], 201);
    }

    /** @return array<string, mixed> */
    private function orderData(Order $order): array
    {
        return ['id' => $order->public_id, 'status' => $order->statusValue()->value, 'currency' => $order->currency, 'subtotal_minor' => $order->subtotal_minor, 'discount_minor' => $order->discount_minor, 'total_minor' => $order->total_minor, 'expires_at' => $order->expiresAt()?->toIso8601String(), 'plan' => $order->planSnapshot()];
    }
}
