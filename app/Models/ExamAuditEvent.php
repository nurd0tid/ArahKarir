<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

class ExamAuditEvent extends Model
{
    use HasPublicUlid;

    public $timestamps = false;

    protected $fillable = ['exam_set_id', 'exam_publication_id', 'actor_user_id', 'action', 'request_id', 'safe_metadata', 'created_at'];

    protected function casts(): array
    {
        return ['safe_metadata' => 'array', 'created_at' => 'immutable_datetime'];
    }
}
