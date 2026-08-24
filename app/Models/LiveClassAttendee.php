<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveClassAttendee extends Model
{
    protected $fillable = ['live_class_id', 'user_id', 'first_join_at', 'last_join_at', 'join_count', 'attendance_status', 'provider_attendance_ref'];

    protected function casts(): array
    {
        return ['first_join_at' => 'immutable_datetime', 'last_join_at' => 'immutable_datetime', 'join_count' => 'integer'];
    }

    /** @return BelongsTo<LiveClass, $this> */
    public function liveClass(): BelongsTo
    {
        return $this->belongsTo(LiveClass::class);
    }
}
