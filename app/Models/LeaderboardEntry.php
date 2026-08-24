<?php

namespace App\Models;

use App\Enums\LeaderboardScopeType;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaderboardEntry extends Model
{
    use HasPublicUlid;

    protected $fillable = ['scope_type', 'scope_id', 'exam_publication_id', 'ranking_season_id', 'user_id', 'counted_attempt_id', 'user_public_id_snapshot', 'display_name_snapshot', 'display_score', 'normalized_score', 'duration_ms', 'completed_exams', 'average_normalized_score', 'rank_sort_key', 'reached_at', 'formula_version', 'generation_id'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<ExamAttempt, $this> */
    public function countedAttempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'counted_attempt_id');
    }

    protected function casts(): array
    {
        return ['scope_type' => LeaderboardScopeType::class, 'display_score' => 'decimal:3', 'normalized_score' => 'decimal:3', 'average_normalized_score' => 'decimal:3', 'rank_sort_key' => 'decimal:3', 'duration_ms' => 'integer', 'completed_exams' => 'integer', 'reached_at' => 'immutable_datetime'];
    }
}
