<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\HasPublicUlid;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use JsonException;

class Order extends Model
{
    use HasPublicUlid;

    protected $fillable = ['status', 'currency', 'subtotal_minor', 'discount_minor', 'total_minor', 'plan_snapshot', 'idempotency_key', 'expires_at', 'paid_at'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'source_order_id');
    }

    public function statusValue(): OrderStatus
    {
        return OrderStatus::from((string) $this->getRawOriginal('status'));
    }

    public function expiresAt(): ?CarbonImmutable
    {
        $value = $this->getRawOriginal('expires_at');

        return $value === null ? null : CarbonImmutable::parse((string) $value);
    }

    /** @return array<string, mixed> */
    public function planSnapshot(): array
    {
        $value = $this->getRawOriginal('plan_snapshot');
        if (is_array($value)) {
            return $value;
        }
        if (! is_string($value) || $value === '') {
            return [];
        }

        try {
            $decoded = json_decode($value, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    protected function casts(): array
    {
        return ['status' => OrderStatus::class, 'plan_snapshot' => 'array', 'expires_at' => 'immutable_datetime', 'paid_at' => 'immutable_datetime'];
    }
}
