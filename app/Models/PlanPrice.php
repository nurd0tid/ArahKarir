<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanPrice extends Model
{
    use HasPublicUlid;

    protected $fillable = ['currency', 'amount_minor', 'original_amount_minor', 'starts_at', 'ends_at', 'status', 'created_by'];

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @param Builder<PlanPrice> $query */
    public function scopeCurrent(Builder $query): void
    {
        $query->where('status', 'active')->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];
    }
}
