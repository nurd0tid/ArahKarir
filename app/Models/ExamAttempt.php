<?php

namespace App\Models;

use App\Enums\ExamAttemptStatus;
use App\Models\Concerns\HasPublicUlid;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property ExamAttemptStatus $status
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $submitted_at
 */
class ExamAttempt extends Model
{
    use HasPublicUlid;

    protected $fillable = ['exam_set_id', 'exam_publication_id', 'user_id', 'attempt_no', 'status', 'started_at', 'expires_at', 'submitted_at', 'last_heartbeat_at', 'final_score', 'max_score', 'normalized_score', 'correct_count', 'wrong_count', 'unanswered_count', 'duration_ms', 'scoring_version', 'ranking_attempt_policy', 'ranking_eligible_snapshot', 'result_visibility_snapshot', 'review_visibility_snapshot', 'general_instruction_version_id', 'invalidated_at', 'invalidated_by', 'invalidation_reason'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<ExamSet, $this> */
    public function examSet(): BelongsTo
    {
        return $this->belongsTo(ExamSet::class);
    }

    /** @return BelongsTo<ExamPublication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(ExamPublication::class, 'exam_publication_id');
    }

    /** @return HasMany<ExamAttemptSubtest, $this> */
    public function subtests(): HasMany
    {
        return $this->hasMany(ExamAttemptSubtest::class)->orderBy('display_order');
    }

    /** @return HasMany<ExamAttemptItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ExamAttemptItem::class)->orderBy('display_order');
    }

    /** @return HasMany<ExamAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class);
    }

    protected function casts(): array
    {
        return ['status' => ExamAttemptStatus::class, 'started_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime', 'submitted_at' => 'immutable_datetime', 'last_heartbeat_at' => 'immutable_datetime', 'ranking_eligible_snapshot' => 'boolean', 'invalidated_at' => 'immutable_datetime', 'final_score' => 'decimal:3', 'max_score' => 'decimal:3', 'normalized_score' => 'decimal:3'];
    }
}
