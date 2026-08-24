<?php

namespace App\Data\Learning;

final readonly class StageProgressionSnapshot
{
    /** @param array<int, array{status: string, label: string, tone: string, best_score: float|null}> $states */
    public function __construct(public array $states, public bool $graduated, public int $completedCount, public int $stageCount) {}

    /** @return array{status: string, label: string, tone: string, best_score: float|null} */
    public function forStage(int $stageId, bool $first): array
    {
        return $this->states[$stageId] ?? [
            'status' => $first ? 'current' : 'upcoming',
            'label' => $first ? 'Tahap aktif' : 'Tahap berikutnya',
            'tone' => $first ? 'success' : 'neutral',
            'best_score' => null,
        ];
    }
}
