<?php

namespace App\Enums;

enum ExamAttemptStatus: string
{
    case Active = 'active';
    case Submitted = 'submitted';
    case FinishedEarly = 'finished_early';
    case AutoSubmitted = 'auto_submitted';
    case Invalidated = 'invalidated';

    public function finalized(): bool
    {
        return $this !== self::Active;
    }
}
