<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionImportRow extends Model
{
    protected $fillable = ['batch_id', 'row_number', 'source_data', 'validation_errors', 'question_id'];

    /** @return BelongsTo<QuestionImportBatch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(QuestionImportBatch::class, 'batch_id');
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    protected function casts(): array
    {
        return [
            'source_data' => 'array',
            'validation_errors' => 'array',
        ];
    }
}
