<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class LegalConsent extends Model
{
    protected $fillable = ['legal_document_id', 'accepted_at', 'ip_hash', 'user_agent_hash'];

    protected static function booted(): void
    {
        static::creating(function (self $consent): void {
            $consent->public_id ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<LegalDocument, $this> */
    public function legalDocument(): BelongsTo
    {
        return $this->belongsTo(LegalDocument::class);
    }

    protected function casts(): array
    {
        return ['accepted_at' => 'immutable_datetime'];
    }
}
