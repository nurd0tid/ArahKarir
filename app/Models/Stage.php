<?php

namespace App\Models;

use App\Enums\StageStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stage extends Model
{
    use HasPublicUlid;

    protected $fillable = ['season_id', 'code', 'name', 'slug', 'intro', 'display_order', 'status', 'metadata'];

    /** @return BelongsTo<Season, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /** @return HasMany<LearningResource, $this> */
    public function resources(): HasMany
    {
        return $this->hasMany(LearningResource::class);
    }

    /** @return HasMany<LiveClass, $this> */
    public function liveClasses(): HasMany
    {
        return $this->hasMany(LiveClass::class);
    }

    /** @return HasMany<ExamSet, $this> */
    public function examSets(): HasMany
    {
        return $this->hasMany(ExamSet::class);
    }

    protected function casts(): array
    {
        return ['status' => StageStatus::class, 'metadata' => 'array'];
    }
}
