<?php

namespace App\Models;

use App\Enums\LearningContentStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FlashcardDeck extends Model
{
    use HasPublicUlid;

    protected $fillable = ['season_id', 'category_id', 'required_feature_id', 'title', 'summary', 'status', 'is_free', 'free_preview_limit', 'display_order', 'published_at'];

    /** @return BelongsTo<Season, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /** @return BelongsTo<FlashcardCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(FlashcardCategory::class, 'category_id');
    }

    /** @return BelongsTo<Feature, $this> */
    public function requiredFeature(): BelongsTo
    {
        return $this->belongsTo(Feature::class, 'required_feature_id');
    }

    /** @return HasMany<Flashcard, $this> */
    public function cards(): HasMany
    {
        return $this->hasMany(Flashcard::class, 'deck_id');
    }

    protected function casts(): array
    {
        return ['status' => LearningContentStatus::class, 'is_free' => 'boolean', 'free_preview_limit' => 'integer', 'display_order' => 'integer', 'published_at' => 'immutable_datetime'];
    }
}
