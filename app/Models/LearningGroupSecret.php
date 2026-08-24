<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningGroupSecret extends Model
{
    protected $fillable = ['learning_group_id', 'invite_url_encrypted'];

    /** @return BelongsTo<LearningGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(LearningGroup::class, 'learning_group_id');
    }

    protected function casts(): array
    {
        return ['invite_url_encrypted' => 'encrypted'];
    }
}
