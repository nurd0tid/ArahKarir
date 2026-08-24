<?php

namespace App\Actions\Exam;

use App\Enums\QuestionVersionStatus;
use App\Models\ExamAuditEvent;
use App\Models\ExamSetItem;
use App\Models\ExamSubtest;
use App\Models\QuestionVersion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class AttachExamQuestionVersion
{
    public function execute(ExamSubtest $subtest, QuestionVersion $version, int $baseOrder, float $pointsCorrect, float $pointsWrong, float $pointsUnanswered, User $actor, ?string $requestId = null): ExamSetItem
    {
        if (! $actor->can('exams.update')) {
            throw new AuthorizationException('Tidak diizinkan mengubah item exam.');
        }
        if ($version->status !== QuestionVersionStatus::Published || $version->published_at === null) {
            throw new InvalidArgumentException('Exam item harus menunjuk question version published.');
        }
        if ($version->question->category_id !== $subtest->category_id || $baseOrder < 1 || $pointsCorrect <= 0) {
            throw new InvalidArgumentException('Question category, order, atau score item tidak valid.');
        }

        return DB::transaction(function () use ($subtest, $version, $baseOrder, $pointsCorrect, $pointsWrong, $pointsUnanswered, $actor, $requestId): ExamSetItem {
            $item = ExamSetItem::query()->updateOrCreate(['exam_set_id' => $subtest->exam_set_id, 'subtest_id' => $subtest->getKey(), 'question_version_id' => $version->getKey()], ['base_order' => $baseOrder, 'points_correct' => $pointsCorrect, 'points_wrong' => $pointsWrong, 'points_unanswered' => $pointsUnanswered]);
            ExamAuditEvent::query()->create(['exam_set_id' => $subtest->exam_set_id, 'actor_user_id' => $actor->getKey(), 'action' => 'exam_item.attached', 'request_id' => $requestId, 'safe_metadata' => ['subtest_id' => $subtest->getKey(), 'question_version_id' => $version->getKey(), 'base_order' => $baseOrder], 'created_at' => now()]);

            return $item;
        });
    }
}
