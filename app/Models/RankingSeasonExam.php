<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RankingSeasonExam extends Model
{
    public $timestamps = false;

    protected $fillable = ['ranking_season_id', 'exam_publication_id', 'weight', 'configured_min_score', 'configured_max_score', 'included_at'];

    /** @return BelongsTo<RankingSeason, $this> */
    public function rankingSeason(): BelongsTo
    {
        return $this->belongsTo(RankingSeason::class);
    }

    /** @return BelongsTo<ExamPublication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(ExamPublication::class, 'exam_publication_id');
    }

    protected function casts(): array
    {
        return ['weight' => 'decimal:3', 'configured_min_score' => 'decimal:3', 'configured_max_score' => 'decimal:3', 'included_at' => 'immutable_datetime'];
    }
}
