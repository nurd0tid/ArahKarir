<?php

namespace App\Data\Learning;

final readonly class VideoLessonCard
{
    public function __construct(public string $publicId, public string $title, public string $description, public string $stageName, public string $provider, public string $status, public string $accessState, public string $ctaLabel, public ?string $ctaUrl, public ?int $durationSeconds, public int $progressPercent) {}

    /** @return array<string, mixed> */
    public function toSafeArray(): array
    {
        return ['id' => $this->publicId, 'title' => $this->title, 'description' => $this->description, 'stage' => $this->stageName, 'provider' => $this->provider, 'status' => $this->status, 'access_state' => $this->accessState, 'cta' => ['label' => $this->ctaLabel, 'url' => $this->ctaUrl], 'duration_seconds' => $this->durationSeconds, 'progress_percent' => $this->progressPercent];
    }
}
