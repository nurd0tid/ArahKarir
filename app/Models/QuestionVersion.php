<?php

namespace App\Models;

use App\Enums\QuestionVersionStatus;
use App\Models\Concerns\HasPublicUlid;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * @property QuestionVersionStatus $status
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $locked_at
 */
class QuestionVersion extends Model
{
    use HasPublicUlid;

    protected $fillable = ['question_id', 'version_no', 'stem_html', 'explanation_html', 'renderer_metadata', 'status', 'published_at', 'locked_at', 'created_by'];

    protected static function booted(): void
    {
        static::updating(function (self $v): void {
            if ($v->getOriginal('published_at') !== null || $v->getOriginal('locked_at') !== null) {
                throw new LogicException('Published or used question versions are immutable; create a new version.');
            }
        });
        static::deleting(function (self $v): void {
            if ($v->published_at !== null || $v->locked_at !== null) {
                throw new LogicException('Published or used question versions cannot be deleted.');
            }
        });
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /** @return HasMany<QuestionOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('display_order');
    }

    /** @return HasMany<ExamSetItem, $this> */
    public function examSetItems(): HasMany
    {
        return $this->hasMany(ExamSetItem::class);
    }

    protected function casts(): array
    {
        return ['renderer_metadata' => 'array', 'status' => QuestionVersionStatus::class, 'published_at' => 'immutable_datetime', 'locked_at' => 'immutable_datetime'];
    }
}
