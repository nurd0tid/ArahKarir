<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionReportEvent extends Model
{
    use HasPublicUlid;

    public const UPDATED_AT = null;

    protected $fillable = ['question_report_id', 'actor_user_id', 'event_type', 'from_status', 'to_status', 'notes', 'request_id', 'created_at'];

    /** @return BelongsTo<QuestionReport, $this> */
    public function report(): BelongsTo
    {
        return $this->belongsTo(QuestionReport::class, 'question_report_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
