<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAnswer extends Model
{
    use HasPublicUlid;

    protected $fillable = ['exam_attempt_id', 'attempt_item_id', 'answer_json', 'client_seq', 'saved_at', 'scored_at', 'awarded_points', 'is_correct'];

    /** @return BelongsTo<ExamAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    /** @return BelongsTo<ExamAttemptItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(ExamAttemptItem::class, 'attempt_item_id');
    }

    protected function casts(): array
    {
        return ['answer_json' => 'array', 'saved_at' => 'immutable_datetime', 'scored_at' => 'immutable_datetime', 'is_correct' => 'boolean', 'awarded_points' => 'decimal:3'];
    }
}
