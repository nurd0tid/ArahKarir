<?php

namespace App\Actions\Commerce;

use App\Contracts\Commerce\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\CommerceOperationException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final readonly class CreatePayment
{
    public function __construct(private PaymentGateway $gateway) {}

    public function execute(User $user, Order $order): Payment
    {
        if ($order->user_id !== $user->getKey()) {
            throw new AuthorizationException;
        }
        $locked = DB::transaction(function () use ($order): Order {
            $current = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            if ($current->statusValue() !== OrderStatus::Pending || $current->expiresAt()?->isPast() === true) {
                throw new CommerceOperationException('ORDER_NOT_PAYABLE', 'Order tidak dapat dibayar.');
            }

            return $current;
        });
        $session = $this->gateway->createPayment($locked);

        return DB::transaction(function () use ($locked, $session): Payment {
            $current = Order::query()->lockForUpdate()->findOrFail($locked->getKey());
            if ($current->statusValue() !== OrderStatus::Pending || $current->expiresAt()?->isPast() === true) {
                throw new CommerceOperationException('ORDER_NOT_PAYABLE', 'Order tidak dapat dibayar.');
            }
            $payment = Payment::query()->firstOrNew(['provider' => $session->provider, 'provider_payment_id' => $session->providerPaymentId]);
            if (! $payment->exists) {
                $payment->order()->associate($current);
                $payment->fill(['status' => PaymentStatus::Pending, 'amount_minor' => $current->total_minor, 'currency' => $current->currency, 'checkout_reference' => $session->checkoutReference, 'provider_metadata' => $session->safeMetadata]);
                $payment->save();
            }

            return $payment;
        }, 3);
    }
}
