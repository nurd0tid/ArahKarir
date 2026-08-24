<?php

namespace App\Services\Commerce;

use App\Data\Commerce\MemberOrderItem;
use App\Data\Commerce\MemberPlanItem;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PlanDurationType;
use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

final class MemberCommercePresenter
{
    /** @return list<MemberPlanItem> */
    public function plans(User $user): array
    {
        $activeSubscriptions = $user->subscriptions()
            ->where('status', SubscriptionStatus::Active)
            ->where('starts_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->get()
            ->keyBy('plan_id');

        return Plan::query()
            ->where('status', PlanStatus::Active)
            ->with('planFeatures.feature')
            ->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->get()
            ->map(function (Plan $plan) use ($activeSubscriptions): ?MemberPlanItem {
                $price = $plan->prices()->current()->orderByRaw('starts_at DESC NULLS LAST')->latest('id')->first();
                if (! $price) {
                    return null;
                }

                $subscription = $activeSubscriptions->get($plan->getKey());
                $activeUntil = $subscription?->getRawOriginal('ends_at');
                $features = $plan->planFeatures
                    ->sortBy('display_order')
                    ->map(fn ($feature): string => (string) ($feature->public_label ?: $feature->feature->name))
                    ->values()
                    ->all();

                return new MemberPlanItem(
                    publicId: (string) $plan->public_id,
                    code: (string) $plan->code,
                    name: (string) $plan->name,
                    description: (string) ($plan->short_description ?: 'Akses belajar sesuai entitlement paket.'),
                    price: (int) $price->amount_minor === 0 ? 'Gratis' : $this->money((int) $price->amount_minor, (string) $price->currency),
                    amountMinor: (int) $price->amount_minor,
                    duration: $this->duration($plan),
                    features: $features,
                    featured: (bool) $plan->is_featured,
                    active: $subscription !== null,
                    activeUntil: $activeUntil === null ? null : CarbonImmutable::parse((string) $activeUntil)->locale('id')->translatedFormat('d M Y'),
                    purchasable: (int) $price->amount_minor > 0,
                    idempotencyKey: (string) Str::uuid(),
                );
            })
            ->filter()
            ->values()
            ->all();
    }

    /** @return LengthAwarePaginator<int, MemberOrderItem> */
    public function orders(User $user, int $perPage = 10): LengthAwarePaginator
    {
        return Order::query()
            ->whereBelongsTo($user)
            ->with(['payments' => fn ($query) => $query->latest('id')])
            ->latest('id')
            ->paginate($perPage)
            ->through(function (Order $order): MemberOrderItem {
                $status = $order->statusValue();
                $snapshot = $order->planSnapshot();
                $payment = $order->payments->first();
                $paymentStatus = $payment instanceof Payment ? $payment->statusValue() : null;
                $paidAt = $order->getRawOriginal('paid_at');

                return new MemberOrderItem(
                    publicId: (string) $order->public_id,
                    planName: (string) ($snapshot['name'] ?? 'Paket belajar'),
                    amount: $this->money((int) $order->total_minor, (string) $order->currency),
                    status: $status->value,
                    statusLabel: $status->label(),
                    statusTone: $status->tone(),
                    createdAt: CarbonImmutable::parse((string) $order->getRawOriginal('created_at'))->locale('id')->translatedFormat('d M Y, H.i'),
                    paidAt: $paidAt === null ? null : CarbonImmutable::parse((string) $paidAt)->locale('id')->translatedFormat('d M Y, H.i'),
                    paymentStatus: $paymentStatus?->label(),
                    retryable: $status === OrderStatus::Pending && $order->expiresAt()?->isFuture() === true && $paymentStatus !== PaymentStatus::Paid,
                );
            });
    }

    private function money(int $amountMinor, string $currency): string
    {
        return Number::currency($amountMinor / 100, in: $currency, locale: 'id');
    }

    private function duration(Plan $plan): string
    {
        return match ($plan->durationType()) {
            PlanDurationType::Days => $plan->duration_value.' hari',
            PlanDurationType::Months => $plan->duration_value.' bulan',
            PlanDurationType::FixedEnd => 'Sampai '.$plan->fixedEndAt()?->locale('id')->translatedFormat('d M Y'),
        };
    }
}
