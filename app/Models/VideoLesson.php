<?php

namespace App\Models;

use App\Enums\VideoLessonStatus;
use App\Enums\VideoProvider;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VideoLesson extends Model
{
    use HasPublicUlid;

    protected $fillable = ['season_id', 'stage_id', 'live_class_id', 'media_asset_id', 'required_feature_id', 'title', 'description', 'provider', 'provider_asset_id', 'visibility', 'status', 'is_free', 'progress_enabled', 'duration_seconds', 'published_at', 'display_order'];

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

    /** @return BelongsTo<LiveClass, $this> */
    public function liveClass(): BelongsTo
    {
        return $this->belongsTo(LiveClass::class);
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class);
    }

    /** @return BelongsTo<Feature, $this> */
    public function requiredFeature(): BelongsTo
    {
        return $this->belongsTo(Feature::class, 'required_feature_id');
    }

    /** @return HasMany<VideoProgress, $this> */
    public function progress(): HasMany
    {
        return $this->hasMany(VideoProgress::class);
    }

    public function providerValue(): VideoProvider
    {
        $value = $this->getAttribute('provider');

        return $value instanceof VideoProvider ? $value : VideoProvider::from((string) $value);
    }

    public function statusValue(): VideoLessonStatus
    {
        $value = $this->getAttribute('status');

        return $value instanceof VideoLessonStatus ? $value : VideoLessonStatus::from((string) $value);
    }

    protected function casts(): array
    {
        return ['provider' => VideoProvider::class, 'status' => VideoLessonStatus::class, 'is_free' => 'boolean', 'progress_enabled' => 'boolean', 'duration_seconds' => 'integer', 'published_at' => 'immutable_datetime'];
    }
}
