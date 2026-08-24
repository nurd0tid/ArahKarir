<?php

namespace App\Models;

use App\Enums\ExamAttemptSubtestStatus;
use App\Enums\ExamNavigationMode;
use App\Models\Concerns\HasPublicUlid;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property ExamAttemptSubtestStatus $status
 * @property ExamNavigationMode $navigation_mode
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $expires_at
 */
class ExamAttemptSubtest extends Model
{
    use HasPublicUlid;

    protected $fillable = ['exam_attempt_id', 'publication_subtest_id', 'instruction_version_id', 'status', 'display_order', 'navigation_mode', 'started_at', 'expires_at', 'finalized_at', 'finalization_reason', 'duration_ms', 'answered_count', 'question_count', 'final_score', 'max_score', 'normalized_score', 'correct_count', 'wrong_count', 'unanswered_count', 'current_position', 'highest_position'];

    /** @return BelongsTo<ExamAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    /** @return BelongsTo<ExamPublicationSubtest, $this> */
    public function publicationSubtest(): BelongsTo
    {
        return $this->belongsTo(ExamPublicationSubtest::class);
    }

    /** @return HasMany<ExamAttemptItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ExamAttemptItem::class, 'attempt_subtest_id')->orderBy('display_order');
    }

    protected function casts(): array
    {
        return ['status' => ExamAttemptSubtestStatus::class, 'navigation_mode' => ExamNavigationMode::class, 'started_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime', 'finalized_at' => 'immutable_datetime', 'final_score' => 'decimal:3', 'max_score' => 'decimal:3', 'normalized_score' => 'decimal:3'];
    }
}
