<?php

namespace App\Data\Exam;

final readonly class ExamSubtestCard
{
    public function __construct(
        public string $publicId,
        public string $code,
        public string $title,
        public int $displayOrder,
        public int $questionCount,
        public int $durationMinutes,
        public string $navigationMode,
        public string $navigationLabel,
        public string $instructionPublicId,
        public string $instructionHtml,
    ) {}
}
