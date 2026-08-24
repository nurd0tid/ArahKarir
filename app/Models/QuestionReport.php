<?php

namespace App\Models;

use App\Enums\QuestionReportIssueType;
use App\Enums\QuestionReportStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property QuestionReportStatus $status */
class QuestionReport extends Model
{
    use HasPublicUlid;

    protected $fillable = ['user_id', 'season_id', 'stage_id', 'exam_set_id', 'exam_subtest_id', 'exam_attempt_id', 'exam_attempt_item_id', 'question_version_id', 'reason_text', 'triage_issue_type', 'status', 'assigned_to_user_id', 'resolution_code', 'resolution_note', 'replacement_question_version_id', 'reported_remaining_seconds', 'presentation_snapshot', 'request_id', 'resolved_at', 'closed_at'];

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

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

    /** @return BelongsTo<ExamSet, $this> */
    public function examSet(): BelongsTo
    {
        return $this->belongsTo(ExamSet::class);
    }

    /** @return BelongsTo<ExamSubtest, $this> */
    public function examSubtest(): BelongsTo
    {
        return $this->belongsTo(ExamSubtest::class);
    }

    /** @return BelongsTo<ExamAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    /** @return BelongsTo<ExamAttemptItem, $this> */
    public function attemptItem(): BelongsTo
    {
        return $this->belongsTo(ExamAttemptItem::class, 'exam_attempt_item_id');
    }

    /** @return BelongsTo<QuestionVersion, $this> */
    public function questionVersion(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class);
    }

    /** @return BelongsTo<QuestionVersion, $this> */
    public function replacementVersion(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class, 'replacement_question_version_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /** @return HasMany<QuestionReportEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(QuestionReportEvent::class);
    }

    protected function casts(): array
    {
        return ['status' => QuestionReportStatus::class, 'triage_issue_type' => QuestionReportIssueType::class, 'presentation_snapshot' => 'array', 'resolved_at' => 'immutable_datetime', 'closed_at' => 'immutable_datetime'];
    }
}
