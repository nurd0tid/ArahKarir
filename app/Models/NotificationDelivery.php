<?php

namespace App\Models;

use App\Enums\TransactionalMailType;
use App\Models\Concerns\HasPublicUlid;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationDelivery extends Model
{
    use HasPublicUlid;

    protected $fillable = ['user_id', 'event_type', 'channel', 'template_key', 'idempotency_key', 'recipient_hash', 'status', 'attempts', 'not_before', 'sent_at', 'failed_at', 'last_error_code'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function eventType(): TransactionalMailType
    {
        return TransactionalMailType::from((string) $this->getRawOriginal('event_type'));
    }

    public function statusValue(): string
    {
        return (string) $this->getRawOriginal('status');
    }

    public function notBefore(): ?CarbonImmutable
    {
        $value = $this->getRawOriginal('not_before');

        return $value === null ? null : CarbonImmutable::parse((string) $value);
    }

    protected function casts(): array
    {
        return ['event_type' => TransactionalMailType::class, 'attempts' => 'integer', 'not_before' => 'immutable_datetime', 'sent_at' => 'immutable_datetime', 'failed_at' => 'immutable_datetime'];
    }
}
