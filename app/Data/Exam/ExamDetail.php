<?php

namespace App\Data\Exam;

final readonly class ExamDetail
{
    /** @param list<ExamSubtestCard> $subtests */
    public function __construct(
        public string $publicId,
        public string $title,
        public string $summary,
        public string $stageName,
        public int $durationMinutes,
        public ?int $maxAttempts,
        public string $rankingLabel,
        public string $resultLabel,
        public string $generalInstructionPublicId,
        public string $generalInstructionHtml,
        public array $subtests,
    ) {}
}
