<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommerceAuditEvent extends Model
{
    use HasPublicUlid;

    public $timestamps = false;

    protected $fillable = ['action', 'entity_type', 'entity_public_id', 'old_values', 'new_values', 'reason', 'request_id', 'created_at'];

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'immutable_datetime'];
    }
}
