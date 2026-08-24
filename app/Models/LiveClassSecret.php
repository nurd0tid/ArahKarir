<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveClassSecret extends Model
{
    protected $fillable = ['live_class_id', 'join_url_encrypted', 'passcode_encrypted'];

    /** @return BelongsTo<LiveClass, $this> */
    public function liveClass(): BelongsTo
    {
        return $this->belongsTo(LiveClass::class);
    }

    protected function casts(): array
    {
        return ['join_url_encrypted' => 'encrypted', 'passcode_encrypted' => 'encrypted'];
    }
}
