<?php

namespace App\Data\Learning;

final readonly class LiveClassCard
{
    public function __construct(
        public string $publicId, public string $title, public string $description, public string $stageName,
        public ?string $mentorName, public string $providerLabel, public string $startsLabel, public string $endsLabel,
        public string $state, public string $stateLabel, public string $stateTone, public string $accessState,
        public string $ctaLabel, public ?string $ctaUrl,
        public ?string $startsAt = null, public ?string $endsAt = null, public ?string $dateKey = null,
    ) {}

    /** @return array<string, mixed> */
    public function toSafeArray(): array
    {
        return ['id' => $this->publicId, 'title' => $this->title, 'description' => $this->description, 'stage' => $this->stageName, 'mentor' => $this->mentorName, 'provider' => $this->providerLabel, 'schedule' => ['starts_at' => $this->startsAt, 'ends_at' => $this->endsAt, 'starts_at_label' => $this->startsLabel, 'ends_at_label' => $this->endsLabel], 'state' => $this->state, 'state_label' => $this->stateLabel, 'access_state' => $this->accessState, 'cta' => ['label' => $this->ctaLabel, 'url' => $this->ctaUrl]];
    }
}
