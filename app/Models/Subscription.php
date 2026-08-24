<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use App\Models\Concerns\HasPublicUlid;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use HasPublicUlid;

    protected $fillable = ['plan_id', 'source_order_id', 'status', 'starts_at', 'ends_at', 'activated_at', 'cancelled_at', 'revoked_at', 'revocation_reason', 'entitlement_snapshot_version'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function sourceOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'source_order_id');
    }

    /** @return HasMany<SubscriptionEntitlement, $this> */
    public function entitlements(): HasMany
    {
        return $this->hasMany(SubscriptionEntitlement::class);
    }

    public function statusValue(): SubscriptionStatus
    {
        return SubscriptionStatus::from((string) $this->getRawOriginal('status'));
    }

    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->getRawOriginal('starts_at'));
    }

    public function endsAt(): ?CarbonImmutable
    {
        $value = $this->getRawOriginal('ends_at');

        return $value === null ? null : CarbonImmutable::parse((string) $value);
    }

    protected function casts(): array
    {
        return ['status' => SubscriptionStatus::class, 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'activated_at' => 'immutable_datetime', 'cancelled_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }
}
