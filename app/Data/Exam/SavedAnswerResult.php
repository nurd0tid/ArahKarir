<?php

namespace App\Data\Exam;

final readonly class SavedAnswerResult
{
    public function __construct(public int $clientSeq, public mixed $answer, public bool $idempotent, public int $answeredCount) {}
}
