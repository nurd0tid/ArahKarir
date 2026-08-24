<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

class QuestionAuditEvent extends Model
{
    use HasPublicUlid;

    public $timestamps = false;

    protected $fillable = ['question_id', 'question_version_id', 'actor_user_id', 'action', 'request_id', 'safe_metadata', 'created_at'];

    protected function casts(): array
    {
        return ['safe_metadata' => 'array', 'created_at' => 'immutable_datetime'];
    }
}
