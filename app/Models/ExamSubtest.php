<?php

namespace App\Models;

use App\Enums\ExamNavigationMode;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSubtest extends Model
{
    use HasPublicUlid;

    protected $fillable = ['exam_set_id', 'category_id', 'code', 'title', 'display_order', 'duration_seconds', 'navigation_mode', 'question_limit', 'is_required'];

    /** @return BelongsTo<ExamSet, $this> */
    public function examSet(): BelongsTo
    {
        return $this->belongsTo(ExamSet::class);
    }

    /** @return BelongsTo<QuestionCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(QuestionCategory::class);
    }

    /** @return HasMany<ExamSetItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ExamSetItem::class, 'subtest_id')->orderBy('base_order');
    }

    /** @return HasMany<ExamInstructionVersion, $this> */
    public function instructions(): HasMany
    {
        return $this->hasMany(ExamInstructionVersion::class, 'subtest_id');
    }

    protected function casts(): array
    {
        return ['navigation_mode' => ExamNavigationMode::class, 'is_required' => 'boolean'];
    }
}
