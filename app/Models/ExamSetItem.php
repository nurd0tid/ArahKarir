<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamSetItem extends Model
{
    protected $fillable = ['exam_set_id', 'subtest_id', 'question_version_id', 'base_order', 'points_correct', 'points_wrong', 'points_unanswered'];

    /** @return BelongsTo<ExamSet, $this> */
    public function examSet(): BelongsTo
    {
        return $this->belongsTo(ExamSet::class);
    }

    /** @return BelongsTo<ExamSubtest, $this> */
    public function subtest(): BelongsTo
    {
        return $this->belongsTo(ExamSubtest::class, 'subtest_id');
    }

    /** @return BelongsTo<QuestionVersion, $this> */
    public function questionVersion(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class);
    }

    protected function casts(): array
    {
        return ['points_correct' => 'decimal:3', 'points_wrong' => 'decimal:3', 'points_unanswered' => 'decimal:3'];
    }
}
