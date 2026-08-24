<?php

namespace App\Models;

use App\Enums\WebhookEventStatus;
use Illuminate\Database\Eloquent\Model;

class PaymentWebhookEvent extends Model
{
    protected $fillable = ['provider', 'provider_event_id', 'status', 'payload_hash', 'safe_metadata', 'received_at', 'processed_at', 'error_code'];

    public function statusValue(): WebhookEventStatus
    {
        return WebhookEventStatus::from((string) $this->getRawOriginal('status'));
    }

    protected function casts(): array
    {
        return ['status' => WebhookEventStatus::class, 'safe_metadata' => 'array', 'received_at' => 'immutable_datetime', 'processed_at' => 'immutable_datetime'];
    }
}
