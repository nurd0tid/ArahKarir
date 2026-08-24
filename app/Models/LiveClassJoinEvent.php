<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

class LiveClassJoinEvent extends Model
{
    use HasPublicUlid;

    protected $fillable = ['live_class_id', 'user_id', 'request_id', 'source', 'redirected_at'];

    protected function casts(): array
    {
        return ['redirected_at' => 'immutable_datetime'];
    }
}
