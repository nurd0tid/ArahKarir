<?php

namespace App\Models;

use App\Enums\LearningContentStatus;
use App\Enums\LearningGroupProvider;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LearningGroup extends Model
{
    use HasPublicUlid;

    protected $fillable = ['season_id', 'required_feature_id', 'provider', 'name', 'summary', 'status', 'is_free', 'display_order', 'published_at'];

    /** @return BelongsTo<Season, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /** @return BelongsTo<Feature, $this> */
    public function requiredFeature(): BelongsTo
    {
        return $this->belongsTo(Feature::class, 'required_feature_id');
    }

    /** @return HasOne<LearningGroupSecret, $this> */
    public function secret(): HasOne
    {
        return $this->hasOne(LearningGroupSecret::class);
    }

    public function providerValue(): LearningGroupProvider
    {
        return LearningGroupProvider::from((string) $this->getRawOriginal('provider'));
    }

    public function statusValue(): LearningContentStatus
    {
        return LearningContentStatus::from((string) $this->getRawOriginal('status'));
    }

    protected function casts(): array
    {
        return ['provider' => LearningGroupProvider::class, 'status' => LearningContentStatus::class, 'is_free' => 'boolean', 'display_order' => 'integer', 'published_at' => 'immutable_datetime'];
    }
}
