<?php

namespace App\Actions\Exam;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptSubtestStatus;
use App\Enums\ExamNavigationMode;
use App\Exceptions\ExamAttemptException;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptEvent;
use App\Models\ExamAttemptItem;
use App\Models\ExamAttemptSubtest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class NavigateExamAttempt
{
    public function execute(User $user, ExamAttempt $attempt, ExamAttemptItem $target, ?string $requestId = null): ExamAttempt
    {
        return DB::transaction(function () use ($user, $attempt, $target, $requestId): ExamAttempt {
            $locked = ExamAttempt::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->user_id !== $user->getKey() || $target->exam_attempt_id !== $locked->getKey()) {
                throw new ExamAttemptException('RESOURCE_NOT_FOUND', 'Item attempt tidak ditemukan.', 404);
            }
            if ($locked->status !== ExamAttemptStatus::Active) {
                throw new ExamAttemptException('EXAM_ATTEMPT_FINALIZED', 'Attempt telah difinalisasi.', 409);
            }

            $subtest = ExamAttemptSubtest::query()->whereKey($target->attempt_subtest_id)->lockForUpdate()->firstOrFail();
            if ($subtest->exam_attempt_id !== $locked->getKey() || $subtest->status !== ExamAttemptSubtestStatus::Active) {
                throw new ExamAttemptException('EXAM_NAVIGATION_NOT_ALLOWED', 'Navigasi ke soal tersebut tidak diizinkan.', 409);
            }
            if ($locked->expires_at <= now() || ($subtest->expires_at !== null && $subtest->expires_at <= now())) {
                throw new ExamAttemptException('EXAM_ATTEMPT_EXPIRED', 'Waktu tryout telah berakhir.', 410, ['attempt_id' => $locked->public_id]);
            }

            $current = (int) $subtest->current_position;
            $destination = (int) $target->display_order;
            $this->guardProgression($subtest, $current, $destination);

            $subtest->forceFill([
                'current_position' => $destination,
                'highest_position' => max((int) $subtest->highest_position, $destination),
            ])->save();
            ExamAttemptEvent::query()->create([
                'exam_attempt_id' => $locked->getKey(),
                'actor_user_id' => $user->getKey(),
                'event_type' => 'navigation.moved',
                'request_id' => $requestId,
                'safe_metadata' => ['from_position' => $current, 'to_position' => $destination],
                'created_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    private function guardProgression(ExamAttemptSubtest $subtest, int $current, int $destination): void
    {
        if ($subtest->navigation_mode === ExamNavigationMode::Free || $destination === $current) {
            return;
        }
        if ($subtest->navigation_mode === ExamNavigationMode::SequentialNoBacktrack && $destination < $current) {
            throw new ExamAttemptException('EXAM_NAVIGATION_NOT_ALLOWED', 'Soal sebelumnya tidak dapat dibuka kembali.', 409);
        }
        if ($destination > $current + 1) {
            throw new ExamAttemptException('EXAM_NAVIGATION_NOT_ALLOWED', 'Soal berikutnya harus dikerjakan berurutan.', 409);
        }
        if ($destination > $current && ! $this->positionAnswered($subtest, $current)) {
            throw new ExamAttemptException('EXAM_CURRENT_QUESTION_ANSWER_REQUIRED', 'Jawab soal saat ini sebelum melanjutkan.', 409);
        }
    }

    private function positionAnswered(ExamAttemptSubtest $subtest, int $position): bool
    {
        return ExamAnswer::query()->whereHas(
            'item',
            fn ($query) => $query->where('attempt_subtest_id', $subtest->getKey())->where('display_order', $position),
        )->exists();
    }
}
