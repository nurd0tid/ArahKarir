<?php

namespace App\Actions\Exam;

use App\Data\Exam\FinishedSubtestResult;
use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptSubtestStatus;
use App\Enums\ExamFinalizationReason;
use App\Exceptions\ExamAttemptException;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptEvent;
use App\Models\ExamAttemptSubtest;
use App\Models\User;
use App\Services\Exam\ExamSubtestScorer;
use Illuminate\Support\Facades\DB;

final readonly class FinishExamSubtest
{
    public function __construct(private FinalizeExamAttempt $finalize, private ExamSubtestScorer $scorer) {}

    public function execute(User $user, ExamAttempt $attempt, ExamAttemptSubtest $subtest, ?string $requestId = null): FinishedSubtestResult
    {
        $result = DB::transaction(function () use ($user, $attempt, $subtest, $requestId): array {
            $lockedAttempt = ExamAttempt::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            $lockedSubtest = ExamAttemptSubtest::query()->whereKey($subtest->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedAttempt->user_id !== $user->getKey() || $lockedSubtest->exam_attempt_id !== $lockedAttempt->getKey()) {
                throw new ExamAttemptException('RESOURCE_NOT_FOUND', 'Subtest attempt tidak ditemukan.', 404);
            }
            if ($lockedSubtest->status !== ExamAttemptSubtestStatus::Active) {
                if (in_array($lockedSubtest->status, [ExamAttemptSubtestStatus::Submitted, ExamAttemptSubtestStatus::AutoSubmitted], true)) {
                    return [$lockedAttempt, $lockedSubtest, true];
                }
                throw new ExamAttemptException('EXAM_NAVIGATION_NOT_ALLOWED', 'Subtest belum aktif.', 409);
            }
            if ($lockedAttempt->status !== ExamAttemptStatus::Active) {
                throw new ExamAttemptException('EXAM_ATTEMPT_FINALIZED', 'Attempt telah difinalisasi.', 409);
            }

            $finishedAt = now()->toImmutable();
            $auto = $lockedAttempt->expires_at <= $finishedAt || ($lockedSubtest->expires_at !== null && $lockedSubtest->expires_at <= $finishedAt);
            $early = ! $auto && (int) $lockedSubtest->answered_count < (int) $lockedSubtest->question_count;
            $reason = $auto ? ExamFinalizationReason::AutoSubmitted : ($early ? ExamFinalizationReason::FinishedEarly : ExamFinalizationReason::Submitted);
            $score = $this->scorer->score($lockedSubtest);
            $durationEnd = $lockedSubtest->expires_at !== null && $lockedSubtest->expires_at < $finishedAt ? $lockedSubtest->expires_at : $finishedAt;
            $lockedSubtest->forceFill(array_merge($score, [
                'status' => $auto ? ExamAttemptSubtestStatus::AutoSubmitted : ExamAttemptSubtestStatus::Submitted,
                'finalized_at' => $finishedAt,
                'finalization_reason' => $reason->value,
                'duration_ms' => $lockedSubtest->started_at === null ? 0 : (int) max(0, round($lockedSubtest->started_at->diffInMilliseconds($durationEnd))),
            ]))->save();
            ExamAttemptEvent::query()->create(['exam_attempt_id' => $lockedAttempt->getKey(), 'actor_user_id' => $user->getKey(), 'event_type' => 'subtest.'.$reason->value, 'request_id' => $requestId, 'safe_metadata' => ['subtest_id' => $lockedSubtest->getKey(), 'answered_count' => (int) $lockedSubtest->answered_count, 'question_count' => (int) $lockedSubtest->question_count], 'created_at' => $finishedAt]);

            return [$lockedAttempt, $lockedSubtest, false];
        });

        [$lockedAttempt, $lockedSubtest, $idempotent] = $result;
        $remaining = $lockedAttempt->subtests()->where('status', ExamAttemptSubtestStatus::Pending)->exists();
        if (! $remaining && $lockedAttempt->status === ExamAttemptStatus::Active) {
            $hasEarly = $lockedAttempt->subtests()->where('finalization_reason', ExamFinalizationReason::FinishedEarly->value)->exists();
            $final = $this->finalize->execute($user, $lockedAttempt, $hasEarly ? ExamFinalizationReason::FinishedEarly : ExamFinalizationReason::Submitted, $requestId);

            return new FinishedSubtestResult($final->attempt, $lockedSubtest->fresh(), (bool) $idempotent, true);
        }

        $freshAttempt = $lockedAttempt->fresh();

        return new FinishedSubtestResult($freshAttempt, $lockedSubtest->fresh(), (bool) $idempotent, $freshAttempt->status->finalized());
    }
}
