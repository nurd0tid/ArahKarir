<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class UserSession extends Model
{
    protected $fillable = [
        'session_fingerprint_hash', 'device_label', 'user_agent_hash', 'last_ip_hash',
        'first_seen_at', 'last_seen_at', 'revoked_at', 'revoked_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $session): void {
            $session->public_id ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param Builder<self> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('revoked_at')
            ->where('last_seen_at', '>=', now()->subMinutes((int) config('session.lifetime')));
    }

    public function lastSeenAt(): CarbonImmutable
    {
        $value = $this->getAttribute('last_seen_at');

        return $value instanceof CarbonImmutable ? $value : CarbonImmutable::parse($value);
    }

    protected function casts(): array
    {
        return [
            'first_seen_at' => 'immutable_datetime',
            'last_seen_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }
}
