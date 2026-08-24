<?php

namespace App\Actions\Commerce;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PlanDurationType;
use App\Enums\SubscriptionStatus;
use App\Enums\TransactionalMailType;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Commerce\CommerceAuditRecorder;
use App\Services\Commerce\EntitlementResolver;
use App\Services\Notifications\TransactionalMailDispatcher;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final readonly class ActivatePaidOrder
{
    public function __construct(private EntitlementResolver $entitlements, private CommerceAuditRecorder $audit, private TransactionalMailDispatcher $mail) {}

    public function execute(Order $order, Payment $payment): Subscription
    {
        return DB::transaction(function () use ($order, $payment): Subscription {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());
            $existing = Subscription::query()->where('source_order_id', $lockedOrder->getKey())->first();
            if ($existing) {
                return $existing;
            }
            $item = $lockedOrder->items()->where('item_type', 'plan')->firstOrFail();
            $plan = Plan::query()->with('planFeatures.feature')->lockForUpdate()->findOrFail($item->item_id);
            $start = now();
            $prior = Subscription::query()->where('user_id', $lockedOrder->user_id)->where('plan_id', $plan->getKey())->where('status', SubscriptionStatus::Active)->where('ends_at', '>', now())->orderByDesc('ends_at')->lockForUpdate()->first();
            $priorEnd = $prior?->endsAt();
            if ($priorEnd !== null) {
                $start = $priorEnd;
            }
            $end = match ($plan->durationType()) {
                PlanDurationType::Days => $start->copy()->addDays((int) $plan->duration_value),
                PlanDurationType::Months => $start->copy()->addMonthsNoOverflow((int) $plan->duration_value),
                PlanDurationType::FixedEnd => $plan->fixedEndAt(),
            };
            if (! $end || $end->lte($start)) {
                throw new RuntimeException('Plan duration is no longer activatable.');
            }
            $lockedPayment->forceFill(['status' => PaymentStatus::Paid, 'paid_at' => now()])->save();
            $lockedOrder->forceFill(['status' => OrderStatus::Paid, 'paid_at' => now()])->save();
            $subscription = new Subscription(['status' => SubscriptionStatus::Active, 'starts_at' => $start, 'ends_at' => $end, 'activated_at' => now(), 'entitlement_snapshot_version' => 1]);
            $subscription->user()->associate($lockedOrder->user_id);
            $subscription->plan()->associate($plan);
            $subscription->sourceOrder()->associate($lockedOrder);
            $subscription->save();
            foreach ($plan->planFeatures as $planFeature) {
                $subscription->entitlements()->create(['feature_key' => $planFeature->feature->key, 'value' => $planFeature->value, 'source_plan_feature_id' => $planFeature->getKey(), 'snapshot_version' => 1]);
            }
            $this->audit->record('payment.paid_subscription.activated', 'subscription', $subscription->public_id, new: ['order_id' => $lockedOrder->public_id, 'plan_code' => $plan->code, 'starts_at' => $start->toIso8601String(), 'ends_at' => $end->toIso8601String()]);
            DB::afterCommit(function () use ($lockedOrder, $subscription, $plan, $end): void {
                $user = $lockedOrder->user;
                $this->entitlements->invalidate($user);
                $this->mail->dispatch($user, TransactionalMailType::PaymentReceipt, 'payment-receipt:order:'.$lockedOrder->getKey(), ['order_public_id' => (string) $lockedOrder->public_id, 'status_label' => 'Lunas', 'amount_label' => 'Rp '.number_format((int) $lockedOrder->total_minor / 100, 0, ',', '.')]);
                $this->mail->dispatch($user, TransactionalMailType::SubscriptionActivated, 'subscription-activated:'.$subscription->getKey(), ['plan_name' => (string) $plan->name, 'ends_at' => $end->timezone(config('app.timezone'))->translatedFormat('d M Y H.i T')]);
            });

            return $subscription->load('entitlements');
        }, 3);
    }
}
