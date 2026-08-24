<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class QuestionAnswerKey extends Model
{
    use HasUlids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['question_version_id', 'answer_type', 'correct_answer_json', 'scoring_config'];

    protected static function booted(): void
    {
        $ensureMutable = function (self $key): void {
            $version = $key->version()->first();
            if ($version?->published_at !== null || $version?->locked_at !== null) {
                throw new LogicException('Answer keys on published or used question versions are immutable.');
            }
        };

        static::updating($ensureMutable);
        static::deleting($ensureMutable);
    }

    /** @return BelongsTo<QuestionVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class, 'question_version_id');
    }

    protected function casts(): array
    {
        return ['correct_answer_json' => 'array', 'scoring_config' => 'array'];
    }
}
