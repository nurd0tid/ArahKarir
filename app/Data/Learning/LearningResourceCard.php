<?php

namespace App\Data\Learning;

final readonly class LearningResourceCard
{
    /** @param list<string> $badges */
    public function __construct(
        public string $publicId,
        public string $type,
        public string $typeLabel,
        public string $icon,
        public string $title,
        public string $summary,
        public string $accessState,
        public string $statusLabel,
        public string $statusTone,
        public string $ctaLabel,
        public ?string $ctaUrl,
        public ?string $countLabel,
        public ?string $xpLabel,
        public ?string $scheduleLabel,
        public array $badges,
    ) {}

    /** @return array<string, mixed> */
    public function toSafeArray(): array
    {
        return [
            'id' => $this->publicId,
            'type' => $this->type,
            'type_label' => $this->typeLabel,
            'title' => $this->title,
            'summary' => $this->summary,
            'access_state' => $this->accessState,
            'status_label' => $this->statusLabel,
            'cta' => ['label' => $this->ctaLabel, 'url' => $this->ctaUrl],
            'metadata' => [
                'count_label' => $this->countLabel,
                'xp_label' => $this->xpLabel,
                'schedule_label' => $this->scheduleLabel,
                'badges' => $this->badges,
            ],
        ];
    }
}
