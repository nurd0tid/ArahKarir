<?php

namespace App\Actions\Commerce;

use App\Enums\OrderStatus;
use App\Enums\PlanStatus;
use App\Exceptions\CommerceOperationException;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateOrder
{
    public function execute(User $user, string $planPublicId, string $idempotencyKey): Order
    {
        return DB::transaction(function () use ($user, $planPublicId, $idempotencyKey): Order {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $existing = Order::query()->whereBelongsTo($user)->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
            $plan = Plan::query()->where('public_id', $planPublicId)->where('status', PlanStatus::Active)->lockForUpdate()->first();
            if (! $plan) {
                throw new CommerceOperationException('PLAN_UNAVAILABLE', 'Paket tidak tersedia.');
            }
            $price = PlanPrice::query()->whereBelongsTo($plan)->current()->orderByRaw('starts_at DESC NULLS LAST')->latest('id')->lockForUpdate()->first();
            if (! $price) {
                throw new CommerceOperationException('PLAN_UNAVAILABLE', 'Harga paket belum tersedia.');
            }
            $snapshot = ['plan_id' => $plan->public_id, 'code' => $plan->code, 'name' => $plan->name, 'duration_type' => $plan->durationType()->value, 'duration_value' => $plan->duration_value, 'fixed_end_at' => $plan->fixedEndAt()?->toIso8601String(), 'price_id' => $price->public_id, 'currency' => $price->currency, 'amount_minor' => $price->amount_minor];
            $order = new Order(['status' => OrderStatus::Pending, 'currency' => $price->currency, 'subtotal_minor' => $price->amount_minor, 'discount_minor' => 0, 'total_minor' => $price->amount_minor, 'plan_snapshot' => $snapshot, 'idempotency_key' => $idempotencyKey, 'expires_at' => now()->addMinutes((int) config('commerce.order_ttl_minutes', 60))]);
            $order->user()->associate($user);
            $order->save();
            $order->items()->create(['item_type' => 'plan', 'item_id' => $plan->getKey(), 'name_snapshot' => $plan->name, 'quantity' => 1, 'unit_amount_minor' => $price->amount_minor, 'total_amount_minor' => $price->amount_minor, 'metadata' => ['duration_type' => $plan->durationType()->value, 'duration_value' => $plan->duration_value, 'fixed_end_at' => $snapshot['fixed_end_at']]]);

            return $order->load('items');
        }, 3);
    }
}
