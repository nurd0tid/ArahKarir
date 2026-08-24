<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class QuestionOption extends Model
{
    use HasPublicUlid;

    protected $fillable = ['question_version_id', 'option_key', 'body_html', 'display_order'];

    protected static function booted(): void
    {
        $ensureMutable = function (self $option): void {
            $version = $option->version()->first();
            if ($version?->published_at !== null || $version?->locked_at !== null) {
                throw new LogicException('Options on published or used question versions are immutable.');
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
}
