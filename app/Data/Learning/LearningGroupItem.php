<?php

namespace App\Data\Learning;

final readonly class LearningGroupItem
{
    public function __construct(
        public string $publicId,
        public string $provider,
        public string $providerLabel,
        public string $name,
        public string $summary,
        public string $accessState,
        public string $statusLabel,
        public string $statusTone,
        public string $ctaLabel,
        public ?string $joinUrl,
    ) {}

    /** @return array<string, mixed> */
    public function toSafeArray(): array
    {
        return [
            'id' => $this->publicId,
            'provider' => $this->provider,
            'provider_label' => $this->providerLabel,
            'name' => $this->name,
            'summary' => $this->summary,
            'access_state' => $this->accessState,
            'status_label' => $this->statusLabel,
            'cta' => ['label' => $this->ctaLabel, 'url' => $this->joinUrl],
        ];
    }
}
