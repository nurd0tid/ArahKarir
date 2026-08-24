<?php

namespace App\Models;

use App\Enums\RankingSeasonStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RankingSeason extends Model
{
    use HasPublicUlid;

    protected $fillable = ['season_id', 'name', 'starts_at', 'ends_at', 'status', 'formula_version', 'published'];

    /** @return BelongsTo<Season, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /** @return HasMany<RankingSeasonExam, $this> */
    public function exams(): HasMany
    {
        return $this->hasMany(RankingSeasonExam::class);
    }

    protected function casts(): array
    {
        return ['status' => RankingSeasonStatus::class, 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'published' => 'boolean'];
    }
}
