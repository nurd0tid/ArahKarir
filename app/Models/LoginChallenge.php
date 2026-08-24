<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginChallenge extends Model
{
    protected $fillable = [
        'public_id', 'secret_digest', 'remember', 'device_label', 'user_agent_hash', 'ip_hash',
        'expires_at', 'consumed_at', 'cancelled_at',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expiresAt(): CarbonImmutable
    {
        $value = $this->getAttribute('expires_at');

        return $value instanceof CarbonImmutable ? $value : CarbonImmutable::parse($value);
    }

    protected function casts(): array
    {
        return [
            'remember' => 'boolean',
            'expires_at' => 'immutable_datetime',
            'consumed_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }
}
