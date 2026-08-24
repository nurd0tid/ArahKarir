<?php

namespace App\Models;

use App\Enums\MemberStageProgressStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property MemberStageProgressStatus $status
 * @property string|null $best_score
 */
class MemberStageProgression extends Model
{
    protected $fillable = ['user_id', 'season_id', 'stage_id', 'status', 'best_score', 'qualifying_attempts', 'completed_by_attempt_id', 'started_at', 'completed_at'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    /** @return BelongsTo<ExamAttempt, $this> */
    public function completedByAttempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'completed_by_attempt_id');
    }

    protected function casts(): array
    {
        return [
            'status' => MemberStageProgressStatus::class,
            'best_score' => 'decimal:3',
            'started_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }
}
