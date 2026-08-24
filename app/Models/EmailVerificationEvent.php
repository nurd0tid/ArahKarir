<?php

namespace App\Models;

use App\Enums\EmailVerificationEventStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailVerificationEvent extends Model
{
    protected $fillable = [
        'public_id', 'purpose', 'status', 'failed_attempts', 'sent_at', 'verified_at', 'invalidated_at', 'expires_at',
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
            'status' => EmailVerificationEventStatus::class,
            'failed_attempts' => 'integer',
            'sent_at' => 'immutable_datetime',
            'verified_at' => 'immutable_datetime',
            'invalidated_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
        ];
    }
}
