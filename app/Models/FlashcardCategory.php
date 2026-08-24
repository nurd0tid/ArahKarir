<?php

namespace App\Models;

use App\Enums\LearningContentStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FlashcardCategory extends Model
{
    use HasPublicUlid;

    protected $fillable = ['season_id', 'name', 'slug', 'status', 'display_order'];

    /** @return BelongsTo<Season, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /** @return HasMany<FlashcardDeck, $this> */
    public function decks(): HasMany
    {
        return $this->hasMany(FlashcardDeck::class, 'category_id');
    }

    protected function casts(): array
    {
        return ['status' => LearningContentStatus::class, 'display_order' => 'integer'];
    }
}
