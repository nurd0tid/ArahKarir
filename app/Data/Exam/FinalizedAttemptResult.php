<?php

namespace App\Data\Exam;

use App\Models\ExamAttempt;

final readonly class FinalizedAttemptResult
{
    public function __construct(public ExamAttempt $attempt, public bool $idempotent) {}

    /** @return array<string, mixed> */
    public function safeSummary(): array
    {
        return ['attempt_id' => $this->attempt->public_id, 'status' => $this->attempt->status->value, 'score' => (float) $this->attempt->final_score, 'max_score' => (float) $this->attempt->max_score, 'normalized_score' => (float) $this->attempt->normalized_score, 'correct_count' => (int) $this->attempt->correct_count, 'wrong_count' => (int) $this->attempt->wrong_count, 'unanswered_count' => (int) $this->attempt->unanswered_count, 'submitted_at' => $this->attempt->submitted_at?->toISOString(), 'idempotent' => $this->idempotent];
    }
}
