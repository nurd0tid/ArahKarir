<?php

namespace App\Data\Exam;

use App\Models\ExamAttempt;
use App\Models\ExamAttemptSubtest;

final readonly class AttemptStartResult
{
    public function __construct(public ExamAttempt $attempt, public ExamAttemptSubtest $subtest, public bool $resumed) {}
}
