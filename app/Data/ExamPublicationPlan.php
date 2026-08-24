<?php

namespace App\Data;

use App\Models\ExamInstructionVersion;

final readonly class ExamPublicationPlan
{
    /**
     * @param  array<int, ExamInstructionVersion>  $subtestInstructions
     */
    public function __construct(
        public ExamInstructionVersion $generalInstruction,
        public array $subtestInstructions,
    ) {}
}
