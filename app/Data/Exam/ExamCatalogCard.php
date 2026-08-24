<?php

namespace App\Data\Exam;

final readonly class ExamCatalogCard
{
    /** @param list<string> $categories */
    public function __construct(
        public string $publicId,
        public string $title,
        public string $summary,
        public string $stageName,
        public string $kind,
        public string $accessState,
        public string $accessLabel,
        public string $ctaLabel,
        public string $ctaUrl,
        public int $subtestCount,
        public int $durationMinutes,
        public ?int $maxAttempts,
        public string $rankingLabel,
        public array $categories,
    ) {}

    /** @return array<string, mixed> */
    public function toSafeArray(): array
    {
        return ['id' => $this->publicId, 'title' => $this->title, 'summary' => $this->summary, 'stage' => $this->stageName, 'kind' => $this->kind, 'access_state' => $this->accessState, 'access_label' => $this->accessLabel, 'cta' => ['label' => $this->ctaLabel, 'url' => $this->ctaUrl], 'subtest_count' => $this->subtestCount, 'duration_minutes' => $this->durationMinutes, 'max_attempts' => $this->maxAttempts, 'ranking_label' => $this->rankingLabel, 'categories' => $this->categories];
    }
}
