<?php

namespace App\Models;

use App\Enums\XpEventType;
use App\Enums\XpSourceType;
use App\Models\Concerns\IsImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class XpLedgerEntry extends Model
{
    use IsImmutableRecord;

    public $timestamps = false;

    protected $table = 'xp_ledger';

    protected $fillable = ['user_id', 'season_id', 'event_type', 'source_type', 'source_id', 'points', 'idempotency_key', 'safe_metadata', 'created_at'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Season, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    protected function casts(): array
    {
        return ['event_type' => XpEventType::class, 'source_type' => XpSourceType::class, 'points' => 'integer', 'safe_metadata' => 'array', 'created_at' => 'immutable_datetime'];
    }
}
