<?php

namespace App\Models;

use App\Enums\QuestionCategoryStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionCategory extends Model
{
    use HasPublicUlid;

    protected $fillable = ['season_id', 'stage_id', 'parent_id', 'code', 'name', 'slug', 'status', 'display_order'];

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

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'category_id');
    }

    /** @return HasMany<ExamSubtest, $this> */
    public function examSubtests(): HasMany
    {
        return $this->hasMany(ExamSubtest::class, 'category_id');
    }

    protected function casts(): array
    {
        return ['status' => QuestionCategoryStatus::class];
    }
}
