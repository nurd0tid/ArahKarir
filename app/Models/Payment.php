<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasPublicUlid;

    protected $fillable = ['provider', 'provider_payment_id', 'status', 'amount_minor', 'currency', 'checkout_reference', 'provider_metadata', 'authorized_at', 'paid_at', 'failed_at', 'refunded_minor'];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function statusValue(): PaymentStatus
    {
        return PaymentStatus::from((string) $this->getRawOriginal('status'));
    }

    protected function casts(): array
    {
        return ['status' => PaymentStatus::class, 'provider_metadata' => 'array', 'authorized_at' => 'immutable_datetime', 'paid_at' => 'immutable_datetime', 'failed_at' => 'immutable_datetime'];
    }
}
