<?php

namespace App\Models;

use App\Enums\SeasonStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property SeasonStatus $status
 * @property bool $is_default
 * @property bool $is_selectable
 * @property bool $requires_entitlement
 * @property CarbonImmutable|null $ends_at
 * @property CarbonImmutable|null $starts_at
 * @property string|null $required_entitlement_code
 */
class Season extends Model
{
    protected $fillable = [
        'code', 'name', 'year', 'status', 'is_default', 'is_selectable', 'display_order',
        'requires_entitlement', 'required_entitlement_code', 'starts_at', 'ends_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $season): void {
            $season->public_id ??= (string) Str::ulid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** @return HasMany<UserSeasonPreference, $this> */
    public function preferences(): HasMany
    {
        return $this->hasMany(UserSeasonPreference::class);
    }

    /** @return HasMany<Stage, $this> */
    public function stages(): HasMany
    {
        return $this->hasMany(Stage::class);
    }

    /** @return HasMany<FlashcardCategory, $this> */
    public function flashcardCategories(): HasMany
    {
        return $this->hasMany(FlashcardCategory::class);
    }

    /** @return HasMany<FlashcardDeck, $this> */
    public function flashcardDecks(): HasMany
    {
        return $this->hasMany(FlashcardDeck::class);
    }

    /** @return HasMany<LearningGroup, $this> */
    public function learningGroups(): HasMany
    {
        return $this->hasMany(LearningGroup::class);
    }

    /** @return HasMany<LiveClass, $this> */
    public function liveClasses(): HasMany
    {
        return $this->hasMany(LiveClass::class);
    }

    /** @return HasMany<ExamSet, $this> */
    public function examSets(): HasMany
    {
        return $this->hasMany(ExamSet::class);
    }

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_default' => 'boolean',
            'is_selectable' => 'boolean',
            'display_order' => 'integer',
            'requires_entitlement' => 'boolean',
            'status' => SeasonStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }
}
