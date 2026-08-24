<?php

namespace App\Actions\Commerce;

use App\Contracts\Commerce\PaymentGateway;
use App\Data\Commerce\PaymentWebhookData;
use App\Data\Commerce\WebhookProcessingResult;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\WebhookEventStatus;
use App\Exceptions\InvalidPaymentWebhookException;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Services\Commerce\CommerceAuditRecorder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final readonly class ProcessPaymentWebhook
{
    public function __construct(
        private PaymentGateway $gateway,
        private ActivatePaidOrder $activate,
        private CommerceAuditRecorder $audit,
    ) {}

    public function execute(string $rawBody, ?string $signature): WebhookProcessingResult
    {
        $data = $this->gateway->verifyAndParseWebhook($rawBody, $signature);
        $event = $this->ensureEvent($data, $rawBody);

        $outcome = DB::transaction(function () use ($event, $data): WebhookProcessingResult|InvalidPaymentWebhookException {
            $lockedEvent = PaymentWebhookEvent::query()->lockForUpdate()->findOrFail($event->getKey());
            $eventStatus = $lockedEvent->statusValue();

            if ($eventStatus === WebhookEventStatus::Processed || $eventStatus === WebhookEventStatus::Ignored) {
                return new WebhookProcessingResult(true, $eventStatus->value);
            }

            $paymentReference = Payment::query()
                ->where('provider', $this->gateway->provider())
                ->where('provider_payment_id', $data->providerPaymentId)
                ->first();

            if (! $paymentReference) {
                $lockedEvent->forceFill([
                    'status' => WebhookEventStatus::Failed,
                    'error_code' => 'PAYMENT_NOT_FOUND',
                    'processed_at' => now(),
                ])->save();

                return new InvalidPaymentWebhookException('Payment was not found.', 422);
            }

            $order = $paymentReference->order()->lockForUpdate()->firstOrFail();
            $payment = Payment::query()->lockForUpdate()->findOrFail($paymentReference->getKey());

            if ((int) $payment->amount_minor !== $data->amountMinor || $payment->currency !== $data->currency) {
                $lockedEvent->forceFill([
                    'status' => WebhookEventStatus::Failed,
                    'error_code' => 'PAYMENT_AMOUNT_MISMATCH',
                    'processed_at' => now(),
                ])->save();

                return new InvalidPaymentWebhookException('Payment amount does not match.', 422);
            }

            if ($data->status === 'paid') {
                $this->activate->execute($order, $payment);
            } elseif ($payment->statusValue() === PaymentStatus::Paid || $order->statusValue() === OrderStatus::Paid) {
                $lockedEvent->forceFill([
                    'status' => WebhookEventStatus::Ignored,
                    'processed_at' => now(),
                    'error_code' => 'STALE_PAYMENT_STATE',
                ])->save();

                return new WebhookProcessingResult(false, WebhookEventStatus::Ignored->value);
            } else {
                $paymentStatus = $data->status === 'failed' ? PaymentStatus::Failed : PaymentStatus::Expired;
                $orderStatus = $data->status === 'failed' ? OrderStatus::Failed : OrderStatus::Expired;
                $oldPaymentStatus = $payment->statusValue()->value;
                $payment->forceFill(['status' => $paymentStatus, 'failed_at' => now()])->save();
                $order->forceFill(['status' => $orderStatus])->save();
                $this->audit->record(
                    'payment.'.$paymentStatus->value,
                    'payment',
                    (string) $payment->public_id,
                    old: ['status' => $oldPaymentStatus],
                    new: ['status' => $paymentStatus->value, 'order_status' => $orderStatus->value],
                );
            }

            $lockedEvent->forceFill([
                'status' => WebhookEventStatus::Processed,
                'processed_at' => now(),
                'error_code' => null,
            ])->save();

            return new WebhookProcessingResult(false, WebhookEventStatus::Processed->value);
        }, 3);

        if ($outcome instanceof InvalidPaymentWebhookException) {
            throw $outcome;
        }

        return $outcome;
    }

    private function ensureEvent(PaymentWebhookData $data, string $rawBody): PaymentWebhookEvent
    {
        $payloadHash = hash('sha256', $rawBody);

        try {
            return PaymentWebhookEvent::query()->create([
                'provider' => $this->gateway->provider(),
                'provider_event_id' => $data->eventId,
                'status' => WebhookEventStatus::Received,
                'payload_hash' => $payloadHash,
                'safe_metadata' => ['payment_id' => $data->providerPaymentId, 'status' => $data->status],
                'received_at' => now(),
            ]);
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23505') {
                throw $exception;
            }

            $event = PaymentWebhookEvent::query()
                ->where('provider', $this->gateway->provider())
                ->where('provider_event_id', $data->eventId)
                ->firstOrFail();

            if (! hash_equals((string) $event->payload_hash, $payloadHash)) {
                throw new InvalidPaymentWebhookException('Webhook event payload does not match its original event.', 422);
            }

            return $event;
        }
    }
}
