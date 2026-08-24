<?php

namespace App\Models;

use App\Enums\LiveClassStatus;
use App\Models\Concerns\HasPublicUlid;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property CarbonImmutable $join_window_open_at
 * @property CarbonImmutable $join_window_close_at
 */
class LiveClass extends Model
{
    use HasPublicUlid;

    protected $fillable = ['season_id', 'stage_id', 'mentor_user_id', 'required_feature_id', 'title', 'description', 'provider', 'provider_event_id', 'status', 'is_free', 'starts_at', 'ends_at', 'join_window_open_at', 'join_window_close_at', 'cancelled_at', 'recording_available_at', 'published_at', 'created_by', 'updated_by'];

    /** @return BelongsTo<Season, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /** @return BelongsTo<Stage, $this> */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /** @return BelongsTo<User, $this> */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_user_id');
    }

    /** @return BelongsTo<Feature, $this> */
    public function requiredFeature(): BelongsTo
    {
        return $this->belongsTo(Feature::class, 'required_feature_id');
    }

    /** @return HasOne<LiveClassSecret, $this> */
    public function secret(): HasOne
    {
        return $this->hasOne(LiveClassSecret::class);
    }

    /** @return HasMany<LiveClassAttendee, $this> */
    public function attendees(): HasMany
    {
        return $this->hasMany(LiveClassAttendee::class);
    }

    public function statusValue(): LiveClassStatus
    {
        $status = $this->getAttribute('status');

        return $status instanceof LiveClassStatus ? $status : LiveClassStatus::from((string) $status);
    }

    protected function casts(): array
    {
        return ['status' => LiveClassStatus::class, 'is_free' => 'boolean', 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'join_window_open_at' => 'immutable_datetime', 'join_window_close_at' => 'immutable_datetime', 'cancelled_at' => 'immutable_datetime', 'recording_available_at' => 'immutable_datetime', 'published_at' => 'immutable_datetime'];
    }
}
