<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamRegradeRun extends Model
{
    use HasPublicUlid;

    public const UPDATED_AT = null;

    protected $fillable = ['question_report_id', 'exam_attempt_id', 'actor_user_id', 'old_score', 'new_score', 'reason', 'request_id', 'created_at'];

    /** @return BelongsTo<QuestionReport, $this> */
    public function report(): BelongsTo
    {
        return $this->belongsTo(QuestionReport::class);
    }

    /** @return BelongsTo<ExamAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class);
    }

    protected function casts(): array
    {
        return ['old_score' => 'decimal:3', 'new_score' => 'decimal:3'];
    }
}
