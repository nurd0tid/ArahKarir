<?php

namespace App\Models;

use App\Enums\QuestionImportBatchStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property QuestionImportBatchStatus $status
 * @property int $invalid_rows
 */
class QuestionImportBatch extends Model
{
    use HasPublicUlid;

    protected $fillable = ['created_by', 'status', 'total_rows', 'valid_rows', 'invalid_rows', 'committed_at'];

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<QuestionImportRow, $this> */
    public function rows(): HasMany
    {
        return $this->hasMany(QuestionImportRow::class, 'batch_id')->orderBy('row_number');
    }

    protected function casts(): array
    {
        return [
            'status' => QuestionImportBatchStatus::class,
            'committed_at' => 'immutable_datetime',
        ];
    }
}
