<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

class LearningGroupJoinEvent extends Model
{
    use HasPublicUlid;

    protected $fillable = ['user_id', 'learning_group_id', 'request_id', 'joined_at'];

    protected function casts(): array
    {
        return ['joined_at' => 'immutable_datetime'];
    }
}
