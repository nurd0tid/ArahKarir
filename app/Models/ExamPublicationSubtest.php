<?php

namespace App\Models;

use App\Enums\ExamNavigationMode;
use App\Models\Concerns\IsImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property ExamNavigationMode $navigation_mode */
class ExamPublicationSubtest extends Model
{
    use IsImmutableRecord;

    protected $fillable = ['exam_publication_id', 'source_subtest_id', 'instruction_version_id', 'category_id', 'code', 'title', 'display_order', 'duration_seconds', 'navigation_mode', 'question_limit', 'is_required'];

    /** @return BelongsTo<ExamPublication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(ExamPublication::class, 'exam_publication_id');
    }

    /** @return BelongsTo<ExamSubtest, $this> */
    public function sourceSubtest(): BelongsTo
    {
        return $this->belongsTo(ExamSubtest::class, 'source_subtest_id');
    }

    /** @return HasMany<ExamPublicationItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ExamPublicationItem::class, 'publication_subtest_id')->orderBy('base_order');
    }

    protected function casts(): array
    {
        return ['navigation_mode' => ExamNavigationMode::class, 'is_required' => 'boolean'];
    }
}
