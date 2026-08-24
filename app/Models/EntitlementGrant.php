<?php

namespace App\Models;

use App\Enums\EntitlementGrantStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntitlementGrant extends Model
{
    use HasPublicUlid;

    protected $fillable = ['feature_key', 'value', 'status', 'source', 'starts_at', 'ends_at', 'reason', 'granted_by', 'revoked_at'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function grantor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    protected function casts(): array
    {
        return ['value' => 'array', 'status' => EntitlementGrantStatus::class, 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }
}
