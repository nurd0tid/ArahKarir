<?php

namespace App\Actions\Exam;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptSubtestStatus;
use App\Exceptions\ExamAttemptException;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptEvent;
use App\Models\ExamAttemptSubtest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class StartNextExamSubtest
{
    public function execute(User $user, ExamAttempt $attempt, ExamAttemptSubtest $subtest, ?string $requestId = null): ExamAttempt
    {
        return DB::transaction(function () use ($user, $attempt, $subtest, $requestId): ExamAttempt {
            $lockedAttempt = ExamAttempt::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            $target = ExamAttemptSubtest::query()->whereKey($subtest->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedAttempt->user_id !== $user->getKey() || $target->exam_attempt_id !== $lockedAttempt->getKey()) {
                throw new ExamAttemptException('RESOURCE_NOT_FOUND', 'Subtest attempt tidak ditemukan.', 404);
            }
            if ($lockedAttempt->status !== ExamAttemptStatus::Active) {
                throw new ExamAttemptException('EXAM_ATTEMPT_FINALIZED', 'Attempt telah difinalisasi.', 409);
            }
            if ($lockedAttempt->expires_at <= now()) {
                throw new ExamAttemptException('EXAM_ATTEMPT_EXPIRED', 'Waktu tryout telah berakhir.', 410, ['attempt_id' => $lockedAttempt->public_id]);
            }
            if ($lockedAttempt->subtests()->where('status', ExamAttemptSubtestStatus::Active)->exists()) {
                throw new ExamAttemptException('EXAM_ATTEMPT_IN_PROGRESS', 'Subtest lain masih aktif.', 409);
            }
            $next = $lockedAttempt->subtests()->where('status', ExamAttemptSubtestStatus::Pending)->orderBy('display_order')->first();
            if (! $next instanceof ExamAttemptSubtest || ! $next->is($target)) {
                throw new ExamAttemptException('EXAM_NAVIGATION_NOT_ALLOWED', 'Pilih subtest berikutnya sesuai urutan.', 409);
            }

            $startedAt = now()->toImmutable();
            $duration = (int) $target->publicationSubtest()->value('duration_seconds');
            $target->forceFill(['status' => ExamAttemptSubtestStatus::Active, 'started_at' => $startedAt, 'expires_at' => min($startedAt->addSeconds($duration), $lockedAttempt->expires_at), 'current_position' => 1, 'highest_position' => 1])->save();
            ExamAttemptEvent::query()->create(['exam_attempt_id' => $lockedAttempt->getKey(), 'actor_user_id' => $user->getKey(), 'event_type' => 'subtest.started', 'request_id' => $requestId, 'safe_metadata' => ['subtest_id' => $target->getKey()], 'created_at' => $startedAt]);

            return $lockedAttempt->fresh();
        });
    }
}
