<?php

namespace App\Models;

use App\Enums\ExamAccessMode;
use App\Enums\ExamKind;
use App\Enums\ExamResultVisibility;
use App\Enums\ExamReviewVisibility;
use App\Enums\RankingAttemptPolicy;
use App\Models\Concerns\HasPublicUlid;
use App\Models\Concerns\IsImmutableRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property ExamKind $exam_kind
 * @property ExamAccessMode $access_mode
 * @property RankingAttemptPolicy $ranking_attempt_policy
 * @property ExamResultVisibility $result_visibility
 * @property ExamReviewVisibility $review_visibility
 * @property CarbonImmutable|null $available_from
 * @property CarbonImmutable|null $available_until
 */
class ExamPublication extends Model
{
    use HasPublicUlid, IsImmutableRecord;

    protected $fillable = ['exam_set_id', 'season_id', 'stage_id', 'required_feature_id', 'revision_no', 'code', 'title', 'slug', 'summary', 'exam_kind', 'access_mode', 'duration_seconds', 'available_from', 'available_until', 'max_attempts', 'ranking_attempt_policy', 'result_visibility', 'review_visibility', 'shuffle_questions', 'shuffle_options', 'ranking_eligible', 'scoring_version', 'configuration_snapshot', 'general_instruction_version_id', 'published_by', 'published_at'];

    /** @return BelongsTo<ExamSet, $this> */
    public function examSet(): BelongsTo
    {
        return $this->belongsTo(ExamSet::class);
    }

    /** @return BelongsTo<Season, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /** @return BelongsTo<ExamInstructionVersion, $this> */
    public function generalInstruction(): BelongsTo
    {
        return $this->belongsTo(ExamInstructionVersion::class, 'general_instruction_version_id');
    }

    /** @return BelongsTo<Feature, $this> */
    public function requiredFeature(): BelongsTo
    {
        return $this->belongsTo(Feature::class, 'required_feature_id');
    }

    /** @return HasMany<ExamPublicationSubtest, $this> */
    public function subtests(): HasMany
    {
        return $this->hasMany(ExamPublicationSubtest::class)->orderBy('display_order');
    }

    protected function casts(): array
    {
        return ['exam_kind' => ExamKind::class, 'access_mode' => ExamAccessMode::class, 'ranking_attempt_policy' => RankingAttemptPolicy::class, 'result_visibility' => ExamResultVisibility::class, 'review_visibility' => ExamReviewVisibility::class, 'available_from' => 'immutable_datetime', 'available_until' => 'immutable_datetime', 'shuffle_questions' => 'boolean', 'shuffle_options' => 'boolean', 'ranking_eligible' => 'boolean', 'configuration_snapshot' => 'array', 'published_at' => 'immutable_datetime'];
    }
}
