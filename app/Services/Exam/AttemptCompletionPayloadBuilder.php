<?php

namespace App\Services\Exam;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptSubtestStatus;
use App\Enums\ExamResultVisibility;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptSubtest;

final readonly class AttemptCompletionPayloadBuilder
{
    /** @return array<string, mixed> */
    public function build(ExamAttempt $attempt): array
    {
        $attempt->loadMissing(['publication', 'subtests.publicationSubtest']);
        $visibility = ExamResultVisibility::tryFrom((string) $attempt->result_visibility_snapshot) ?? ExamResultVisibility::AfterExam;
        $attemptFinalized = $attempt->status !== ExamAttemptStatus::Active;
        $windowClosed = $attempt->publication->available_until !== null && $attempt->publication->available_until <= now();
        $mayShowAttemptResult = $attemptFinalized && match ($visibility) {
            ExamResultVisibility::AfterSubtest, ExamResultVisibility::AfterExam => true,
            ExamResultVisibility::AfterWindow => $windowClosed,
        };
        $next = $attempt->subtests->first(fn (ExamAttemptSubtest $candidate): bool => $candidate->status === ExamAttemptSubtestStatus::Pending);

        return [
            'mode' => 'completion',
            'attempt_id' => $attempt->public_id,
            'status' => $attempt->status->value,
            'attempt_no' => (int) $attempt->attempt_no,
            'exam' => ['id' => $attempt->publication->public_id, 'title' => $attempt->publication->title],
            'server_time' => now()->utc()->toIso8601String(),
            'result_visibility' => $visibility->value,
            'result_code' => $mayShowAttemptResult ? 'EXAM_RESULT_AVAILABLE' : 'EXAM_RESULT_NOT_AVAILABLE',
            'result' => $mayShowAttemptResult ? $this->result($attempt) : null,
            'next_subtest' => $next instanceof ExamAttemptSubtest ? ['id' => $next->public_id, 'title' => $next->publicationSubtest->title, 'display_order' => (int) $next->display_order] : null,
            'subtests' => $attempt->subtests->map(function (ExamAttemptSubtest $subtest) use ($visibility, $attemptFinalized, $windowClosed): array {
                $finalized = in_array($subtest->status, [ExamAttemptSubtestStatus::Submitted, ExamAttemptSubtestStatus::AutoSubmitted], true);
                $visible = $finalized && match ($visibility) {
                    ExamResultVisibility::AfterSubtest => true,
                    ExamResultVisibility::AfterExam => $attemptFinalized,
                    ExamResultVisibility::AfterWindow => $windowClosed,
                };

                return [
                    'id' => $subtest->public_id,
                    'title' => $subtest->publicationSubtest->title,
                    'display_order' => (int) $subtest->display_order,
                    'status' => $subtest->status->value,
                    'answered_count' => (int) $subtest->answered_count,
                    'question_count' => (int) $subtest->question_count,
                    'duration_ms' => $subtest->duration_ms === null ? null : (int) $subtest->duration_ms,
                    'finalization_reason' => $subtest->finalization_reason,
                    'result' => $visible ? $this->result($subtest) : null,
                ];
            })->values()->all(),
        ];
    }

    /** @return array{score: float, max_score: float, normalized_score: float, correct_count: int, wrong_count: int, unanswered_count: int} */
    private function result(ExamAttempt|ExamAttemptSubtest $record): array
    {
        return [
            'score' => (float) $record->final_score,
            'max_score' => (float) $record->max_score,
            'normalized_score' => (float) $record->normalized_score,
            'correct_count' => (int) $record->correct_count,
            'wrong_count' => (int) $record->wrong_count,
            'unanswered_count' => (int) $record->unanswered_count,
        ];
    }
}
