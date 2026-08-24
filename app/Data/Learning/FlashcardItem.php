<?php

namespace App\Data\Learning;

final readonly class FlashcardItem
{
    public function __construct(public string $publicId, public string $frontHtml, public string $backHtml) {}

    /** @return array<string, string> */
    public function toSafeArray(): array
    {
        return ['id' => $this->publicId, 'front_html' => $this->frontHtml, 'back_html' => $this->backHtml];
    }
}
