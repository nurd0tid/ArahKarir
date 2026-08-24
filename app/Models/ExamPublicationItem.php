<?php

namespace App\Models;

use App\Models\Concerns\IsImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamPublicationItem extends Model
{
    use IsImmutableRecord;

    protected $fillable = ['publication_subtest_id', 'question_version_id', 'base_order', 'points_correct', 'points_wrong', 'points_unanswered'];

    /** @return BelongsTo<ExamPublicationSubtest, $this> */
    public function publicationSubtest(): BelongsTo
    {
        return $this->belongsTo(ExamPublicationSubtest::class, 'publication_subtest_id');
    }

    /** @return BelongsTo<QuestionVersion, $this> */
    public function questionVersion(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class);
    }
}
