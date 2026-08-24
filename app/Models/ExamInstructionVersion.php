<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ExamInstructionVersion extends Model
{
    use HasPublicUlid;

    protected $fillable = ['exam_set_id', 'subtest_id', 'context', 'version_no', 'content_html', 'published_at', 'locked_at', 'created_by'];

    protected static function booted(): void
    {
        static::updating(function (self $version): void {
            if ($version->getOriginal('published_at') !== null || $version->getOriginal('locked_at') !== null) {
                throw new LogicException('Published instruction versions are immutable; create a new version.');
            }
        });
        static::deleting(function (self $version): void {
            if ($version->published_at !== null || $version->locked_at !== null) {
                throw new LogicException('Published instruction versions cannot be deleted.');
            }
        });
    }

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

    protected function casts(): array
    {
        return ['published_at' => 'immutable_datetime', 'locked_at' => 'immutable_datetime'];
    }
}
