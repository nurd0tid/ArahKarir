<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LegalDocument extends Model
{
    protected $fillable = ['public_id', 'type', 'version', 'effective_at', 'content_hash', 'is_active'];

    /** @return HasMany<LegalConsent, $this> */
    public function consents(): HasMany
    {
        return $this->hasMany(LegalConsent::class);
    }

    protected function casts(): array
    {
        return [
            'effective_at' => 'immutable_datetime',
            'is_active' => 'boolean',
        ];
    }
}
