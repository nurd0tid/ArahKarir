<?php

namespace App\Enums;

enum ExamFinalizationReason: string
{
    case Submitted = 'submitted';
    case FinishedEarly = 'finished_early';
    case AutoSubmitted = 'auto_submitted';

    public function attemptStatus(): ExamAttemptStatus
    {
        return match ($this) {
            self::Submitted => ExamAttemptStatus::Submitted, self::FinishedEarly => ExamAttemptStatus::FinishedEarly, self::AutoSubmitted => ExamAttemptStatus::AutoSubmitted
        };
    }
}
