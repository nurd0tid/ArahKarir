<?php

namespace App\Models;

use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Question extends Model
{
    use HasPublicUlid,SoftDeletes;

    protected $fillable = ['category_id', 'question_type', 'status', 'difficulty', 'created_by', 'reviewed_by'];

    /** @return BelongsTo<QuestionCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(QuestionCategory::class);
    }

    /** @return HasMany<QuestionVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(QuestionVersion::class);
    }

    public function typeValue(): QuestionType
    {
        $value = $this->getAttribute('question_type');

        return $value instanceof QuestionType ? $value : QuestionType::from((string) $value);
    }

    protected function casts(): array
    {
        return ['question_type' => QuestionType::class, 'status' => QuestionStatus::class];
    }
}
