<?php

namespace App\Actions\Exam;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptSubtestStatus;
use App\Exceptions\ExamAttemptException;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptSubtest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class HeartbeatExamAttempt
{
    /** @return array{attempt_id: string, server_time: string, expires_at: string, remaining_seconds: int} */
    public function execute(User $user, ExamAttempt $attempt): array
    {
        return DB::transaction(function () use ($user, $attempt): array {
            $locked = ExamAttempt::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->user_id !== $user->getKey()) {
                throw new ExamAttemptException('RESOURCE_NOT_FOUND', 'Attempt tidak ditemukan.', 404);
            }
            if ($locked->status !== ExamAttemptStatus::Active) {
                throw new ExamAttemptException('EXAM_ATTEMPT_FINALIZED', 'Attempt telah difinalisasi.', 409);
            }

            $activeSubtest = $locked->subtests()->where('status', ExamAttemptSubtestStatus::Active)->first();
            $expired = $locked->expires_at <= now()
                || ($activeSubtest instanceof ExamAttemptSubtest && $activeSubtest->expires_at !== null && $activeSubtest->expires_at <= now());
            if ($expired) {
                throw new ExamAttemptException('EXAM_ATTEMPT_EXPIRED', 'Waktu tryout telah berakhir.', 410, ['attempt_id' => $locked->public_id]);
            }

            $serverTime = now()->toImmutable();
            $locked->forceFill(['last_heartbeat_at' => $serverTime])->save();

            return [
                'attempt_id' => (string) $locked->public_id,
                'server_time' => $serverTime->utc()->toIso8601String(),
                'expires_at' => $locked->expires_at->utc()->toIso8601String(),
                'remaining_seconds' => (int) max(0, floor($serverTime->diffInSeconds($locked->expires_at, false))),
            ];
        });
    }
}
