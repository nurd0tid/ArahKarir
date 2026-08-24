<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Feature extends Model
{
    protected $fillable = ['key', 'name', 'description', 'value_type', 'status'];

    /** @return HasMany<PlanFeature, $this> */
    public function planFeatures(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    /** @return HasMany<LearningResource, $this> */
    public function learningResources(): HasMany
    {
        return $this->hasMany(LearningResource::class, 'required_feature_id');
    }

    /** @return HasMany<FlashcardDeck, $this> */
    public function flashcardDecks(): HasMany
    {
        return $this->hasMany(FlashcardDeck::class, 'required_feature_id');
    }

    /** @return HasMany<LearningGroup, $this> */
    public function learningGroups(): HasMany
    {
        return $this->hasMany(LearningGroup::class, 'required_feature_id');
    }

    /** @return HasMany<LiveClass, $this> */
    public function liveClasses(): HasMany
    {
        return $this->hasMany(LiveClass::class, 'required_feature_id');
    }
}
