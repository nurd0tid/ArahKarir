<?php

namespace App\Services\Learning;

use App\Data\Learning\FlashcardDeckItem;
use App\Data\Learning\FlashcardItem;
use App\Enums\LearningContentStatus;
use App\Models\Flashcard;
use App\Models\FlashcardCategory;
use App\Models\FlashcardDeck;
use App\Models\Season;
use App\Models\User;
use App\Services\Commerce\EntitlementResolver;
use App\Support\Content\HtmlContentSanitizer;

final readonly class FlashcardCatalogService
{
    public function __construct(
        private EntitlementResolver $entitlements,
        private HtmlContentSanitizer $sanitizer,
    ) {}

    /** @return list<array{id: string, name: string}> */
    public function categories(Season $season): array
    {
        return FlashcardCategory::query()
            ->whereBelongsTo($season)
            ->where('status', LearningContentStatus::Published)
            ->whereHas('decks', fn ($query) => $query->where('status', LearningContentStatus::Published))
            ->orderBy('display_order')
            ->get(['public_id', 'name'])
            ->map(fn (FlashcardCategory $category): array => ['id' => (string) $category->public_id, 'name' => (string) $category->name])
            ->all();
    }

    /** @return list<FlashcardDeckItem> */
    public function decks(User $user, Season $season, ?string $categoryPublicId = null): array
    {
        return FlashcardDeck::query()
            ->whereBelongsTo($season)
            ->where('status', LearningContentStatus::Published)
            ->when($categoryPublicId, fn ($query, string $id) => $query->whereHas('category', fn ($category) => $category->where('public_id', $id)))
            ->with(['category', 'requiredFeature'])
            ->withCount(['cards' => fn ($query) => $query->where('status', LearningContentStatus::Published)])
            ->orderBy('display_order')
            ->get()
            ->map(fn (FlashcardDeck $deck): FlashcardDeckItem => $this->deckItem($user, $deck))
            ->all();
    }

    /** @return list<FlashcardItem> */
    public function visibleCards(User $user, FlashcardDeck $deck): array
    {
        $fullAccess = $this->hasFullAccess($user, $deck);
        $limit = $fullAccess ? null : ((bool) $deck->is_free ? max(0, (int) $deck->free_preview_limit) : 0);

        if ($limit === 0) {
            return [];
        }

        $query = Flashcard::query()
            ->whereBelongsTo($deck, 'deck')
            ->where('status', LearningContentStatus::Published)
            ->orderBy('display_order');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get(['public_id', 'front_html', 'back_html'])
            ->map(fn (Flashcard $card): FlashcardItem => new FlashcardItem(
                (string) $card->public_id,
                $this->sanitizer->sanitize((string) $card->front_html),
                $this->sanitizer->sanitize((string) $card->back_html),
            ))
            ->all();
    }

    public function mayRead(User $user, FlashcardDeck $deck): bool
    {
        return $this->hasFullAccess($user, $deck) || ((bool) $deck->is_free && (int) $deck->free_preview_limit > 0);
    }

    public function hasFullAccess(User $user, FlashcardDeck $deck): bool
    {
        $feature = $deck->requiredFeature;

        return $feature !== null && $this->entitlements->allows($user, (string) $feature->key);
    }

    private function deckItem(User $user, FlashcardDeck $deck): FlashcardDeckItem
    {
        $fullAccess = $this->hasFullAccess($user, $deck);
        $visibleCount = $fullAccess
            ? (int) $deck->cards_count
            : ((bool) $deck->is_free ? min((int) $deck->cards_count, (int) $deck->free_preview_limit) : 0);
        [$state, $label, $tone, $cta] = match (true) {
            $fullAccess => ['available_full', 'Akses penuh', 'success', 'Mulai belajar'],
            $visibleCount > 0 => ['available_preview', $visibleCount.' kartu preview', 'info', 'Buka preview'],
            default => ['locked_subscription', 'Paket diperlukan', 'neutral', 'Lihat paket'],
        };

        return new FlashcardDeckItem(
            (string) $deck->public_id,
            (string) $deck->category->public_id,
            (string) $deck->category->name,
            (string) $deck->title,
            (string) $deck->summary,
            (int) $deck->cards_count,
            $visibleCount,
            $state,
            $label,
            $tone,
            $cta,
            $visibleCount > 0 ? route('member.flashcards.show', $deck) : route('member.packages.index'),
        );
    }
}
