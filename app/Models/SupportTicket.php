<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class SupportTicket extends Model
{
    use HasPublicUlid;

    protected $fillable = ['user_id', 'assigned_to_user_id', 'category', 'subject', 'message', 'status', 'priority', 'last_replied_at', 'resolved_at'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    protected function casts(): array
    {
        return ['last_replied_at' => 'immutable_datetime', 'resolved_at' => 'immutable_datetime'];
    }
}
