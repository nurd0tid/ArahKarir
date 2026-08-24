<?php

namespace App\Data\Exam;

use App\Models\ExamAttempt;
use App\Models\ExamAttemptSubtest;

final readonly class FinishedSubtestResult
{
    public function __construct(public ExamAttempt $attempt, public ExamAttemptSubtest $subtest, public bool $idempotent, public bool $attemptFinalized) {}
}
