<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoProgress extends Model
{
    protected $table = 'video_progress';

    protected $fillable = ['user_id', 'video_lesson_id', 'last_position_seconds', 'watched_seconds', 'completed_at'];

    protected function casts(): array
    {
        return ['last_position_seconds' => 'integer', 'watched_seconds' => 'integer', 'completed_at' => 'immutable_datetime'];
    }
}
