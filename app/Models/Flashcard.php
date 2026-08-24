<?php

namespace App\Models;

use App\Enums\LearningContentStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Flashcard extends Model
{
    use HasPublicUlid;

    protected $fillable = ['deck_id', 'front_html', 'back_html', 'media_asset_id', 'display_order', 'status'];

    /** @return BelongsTo<FlashcardDeck, $this> */
    public function deck(): BelongsTo
    {
        return $this->belongsTo(FlashcardDeck::class, 'deck_id');
    }

    protected function casts(): array
    {
        return ['status' => LearningContentStatus::class, 'display_order' => 'integer'];
    }
}
