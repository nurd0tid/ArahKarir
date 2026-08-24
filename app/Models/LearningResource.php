<?php

namespace App\Models;

use App\Enums\LearningResourceStatus;
use App\Enums\LearningResourceType;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use JsonException;

class LearningResource extends Model
{
    use HasPublicUlid;

    protected $fillable = ['season_id', 'stage_id', 'required_feature_id', 'resource_type', 'title', 'summary', 'status', 'is_free', 'public_metadata', 'starts_at', 'published_at', 'display_order', 'created_by'];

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

    /** @return BelongsTo<Feature, $this> */
    public function requiredFeature(): BelongsTo
    {
        return $this->belongsTo(Feature::class, 'required_feature_id');
    }

    public function typeValue(): LearningResourceType
    {
        return LearningResourceType::from((string) $this->getRawOriginal('resource_type'));
    }

    public function statusValue(): LearningResourceStatus
    {
        return LearningResourceStatus::from((string) $this->getRawOriginal('status'));
    }

    /** @return array<string, mixed> */
    public function safeMetadata(): array
    {
        $value = $this->getRawOriginal('public_metadata');
        if (is_array($value)) {
            return $value;
        }
        if (! is_string($value) || $value === '') {
            return [];
        }

        try {
            $decoded = json_decode($value, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    protected function casts(): array
    {
        return ['resource_type' => LearningResourceType::class, 'status' => LearningResourceStatus::class, 'is_free' => 'boolean', 'public_metadata' => 'array', 'starts_at' => 'immutable_datetime', 'published_at' => 'immutable_datetime'];
    }
}
