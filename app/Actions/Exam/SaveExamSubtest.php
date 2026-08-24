<?php

namespace App\Actions\Exam;

use App\Enums\ExamNavigationMode;
use App\Models\ExamAuditEvent;
use App\Models\ExamSet;
use App\Models\ExamSubtest;
use App\Models\QuestionCategory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SaveExamSubtest
{
    public function execute(ExamSet $exam, ?ExamSubtest $subtest, QuestionCategory $category, string $code, string $title, int $displayOrder, int $durationSeconds, ExamNavigationMode $navigationMode, int $questionLimit, bool $required, User $actor, ?string $requestId = null): ExamSubtest
    {
        if (! $actor->can($subtest === null ? 'exams.create' : 'exams.update')) {
            throw new AuthorizationException('Tidak diizinkan menyimpan subtest.');
        }
        if ($subtest !== null && $subtest->exam_set_id !== $exam->getKey()) {
            throw new InvalidArgumentException('Subtest tidak berada pada exam set yang dipilih.');
        }
        if ($category->season_id !== $exam->season_id || $category->stage_id !== $exam->stage_id) {
            throw new InvalidArgumentException('Category tidak berada pada season/stage exam set.');
        }
        if (trim($code) === '' || trim($title) === '' || $displayOrder < 1 || $durationSeconds < 1 || $questionLimit < 1) {
            throw new InvalidArgumentException('Konfigurasi subtest tidak valid.');
        }

        return DB::transaction(function () use ($exam, $subtest, $category, $code, $title, $displayOrder, $durationSeconds, $navigationMode, $questionLimit, $required, $actor, $requestId): ExamSubtest {
            ExamSet::query()->whereKey($exam->getKey())->lockForUpdate()->firstOrFail();
            $target = $subtest ?? new ExamSubtest;
            $target->fill(['exam_set_id' => $exam->getKey(), 'category_id' => $category->getKey(), 'code' => trim($code), 'title' => trim($title), 'display_order' => $displayOrder, 'duration_seconds' => $durationSeconds, 'navigation_mode' => $navigationMode, 'question_limit' => $questionLimit, 'is_required' => $required])->save();
            ExamAuditEvent::query()->create(['exam_set_id' => $exam->getKey(), 'actor_user_id' => $actor->getKey(), 'action' => 'subtest.saved', 'request_id' => $requestId, 'safe_metadata' => ['subtest_id' => $target->getKey(), 'category_id' => $category->getKey(), 'navigation_mode' => $navigationMode->value], 'created_at' => now()]);

            return $target;
        });
    }
}
