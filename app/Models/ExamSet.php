<?php

namespace App\Models;

use App\Enums\ExamAccessMode;
use App\Enums\ExamKind;
use App\Enums\ExamResultVisibility;
use App\Enums\ExamReviewVisibility;
use App\Enums\ExamSetStatus;
use App\Enums\RankingAttemptPolicy;
use App\Models\Concerns\HasPublicUlid;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property ExamKind $exam_kind
 * @property ExamAccessMode $access_mode
 * @property ExamSetStatus $status
 * @property RankingAttemptPolicy $ranking_attempt_policy
 * @property ExamResultVisibility $result_visibility
 * @property ExamReviewVisibility $review_visibility
 * @property CarbonImmutable|null $available_from
 * @property CarbonImmutable|null $available_until
 * @property int|null $required_feature_id
 * @property int|null $max_attempts
 * @property bool $ranking_eligible
 * @property bool $shuffle_questions
 * @property bool $shuffle_options
 */
class ExamSet extends Model
{
    use HasPublicUlid, SoftDeletes;

    protected $fillable = ['season_id', 'stage_id', 'required_feature_id', 'code', 'title', 'slug', 'summary', 'exam_kind', 'access_mode', 'status', 'duration_seconds', 'available_from', 'available_until', 'max_attempts', 'ranking_attempt_policy', 'result_visibility', 'review_visibility', 'shuffle_questions', 'shuffle_options', 'ranking_eligible', 'scoring_version', 'created_by'];

    /** @return BelongsTo<Season, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /** @return BelongsTo<Stage, $this> */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /** @return BelongsTo<Feature, $this> */
    public function requiredFeature(): BelongsTo
    {
        return $this->belongsTo(Feature::class, 'required_feature_id');
    }

    /** @return HasMany<ExamSubtest, $this> */
    public function subtests(): HasMany
    {
        return $this->hasMany(ExamSubtest::class)->orderBy('display_order');
    }

    /** @return HasMany<ExamInstructionVersion, $this> */
    public function instructions(): HasMany
    {
        return $this->hasMany(ExamInstructionVersion::class);
    }

    /** @return HasMany<ExamPublication, $this> */
    public function publications(): HasMany
    {
        return $this->hasMany(ExamPublication::class)->orderByDesc('revision_no');
    }

    /** @return HasOne<ExamPublication, $this> */
    public function currentPublication(): HasOne
    {
        return $this->hasOne(ExamPublication::class)->ofMany('revision_no', 'max');
    }

    protected function casts(): array
    {
        return ['exam_kind' => ExamKind::class, 'access_mode' => ExamAccessMode::class, 'status' => ExamSetStatus::class, 'ranking_attempt_policy' => RankingAttemptPolicy::class, 'result_visibility' => ExamResultVisibility::class, 'review_visibility' => ExamReviewVisibility::class, 'available_from' => 'immutable_datetime', 'available_until' => 'immutable_datetime', 'shuffle_questions' => 'boolean', 'shuffle_options' => 'boolean', 'ranking_eligible' => 'boolean'];
    }
}
