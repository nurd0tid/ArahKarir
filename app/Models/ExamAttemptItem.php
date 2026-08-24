<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use App\Models\Concerns\IsImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** @property list<string> $option_order */
class ExamAttemptItem extends Model
{
    use HasPublicUlid, IsImmutableRecord;

    protected $fillable = ['exam_attempt_id', 'attempt_subtest_id', 'publication_item_id', 'question_version_id', 'display_order', 'option_order', 'points_correct', 'points_wrong', 'points_unanswered'];

    /** @return BelongsTo<ExamAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    /** @return BelongsTo<ExamAttemptSubtest, $this> */
    public function subtest(): BelongsTo
    {
        return $this->belongsTo(ExamAttemptSubtest::class, 'attempt_subtest_id');
    }

    /** @return BelongsTo<QuestionVersion, $this> */
    public function questionVersion(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class);
    }

    /** @return HasOne<ExamAnswer, $this> */
    public function answer(): HasOne
    {
        return $this->hasOne(ExamAnswer::class, 'attempt_item_id');
    }

    protected function casts(): array
    {
        return ['option_order' => 'array', 'points_correct' => 'decimal:3', 'points_wrong' => 'decimal:3', 'points_unanswered' => 'decimal:3'];
    }
}
