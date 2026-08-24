<?php

namespace App\Data\Learning;

final readonly class FlashcardDeckItem
{
    public function __construct(
        public string $publicId,
        public string $categoryPublicId,
        public string $categoryName,
        public string $title,
        public string $summary,
        public int $cardCount,
        public int $visibleCardCount,
        public string $accessState,
        public string $statusLabel,
        public string $statusTone,
        public string $ctaLabel,
        public string $ctaUrl,
    ) {}

    /** @return array<string, mixed> */
    public function toSafeArray(): array
    {
        return [
            'id' => $this->publicId,
            'category' => ['id' => $this->categoryPublicId, 'name' => $this->categoryName],
            'title' => $this->title,
            'summary' => $this->summary,
            'card_count' => $this->cardCount,
            'visible_card_count' => $this->visibleCardCount,
            'access_state' => $this->accessState,
            'status_label' => $this->statusLabel,
            'cta' => ['label' => $this->ctaLabel, 'url' => $this->ctaUrl],
        ];
    }
}
