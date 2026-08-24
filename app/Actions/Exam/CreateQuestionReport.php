<?php

namespace App\Actions\Exam;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptSubtestStatus;
use App\Enums\QuestionReportStatus;
use App\Exceptions\QuestionReportException;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptItem;
use App\Models\QuestionReport;
use App\Models\QuestionReportEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class CreateQuestionReport
{
    public function execute(User $user, ExamAttempt $attempt, string $questionToken, string $reason, ?string $requestId = null): QuestionReport
    {
        $reason = Str::of(strip_tags($reason))->squish()->toString();
        if (mb_strlen($reason) < 10 || mb_strlen($reason) > 1000) {
            throw new QuestionReportException('QUESTION_REPORT_VALIDATION_FAILED', 'Alasan wajib berisi 10–1000 karakter.', 422);
        }

        return DB::transaction(function () use ($user, $attempt, $questionToken, $reason, $requestId): QuestionReport {
            $locked = ExamAttempt::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->user_id !== $user->getKey()) {
                throw new QuestionReportException('QUESTION_REPORT_NOT_FOUND', 'Attempt atau soal tidak ditemukan.', 404);
            }
            if ($locked->status !== ExamAttemptStatus::Active) {
                throw new QuestionReportException('QUESTION_REPORT_NOT_FOUND', 'Pelaporan dari sesi ini tidak tersedia.', 404);
            }

            $item = ExamAttemptItem::query()->where('public_id', $questionToken)->where('exam_attempt_id', $locked->getKey())->first();
            if (! $item instanceof ExamAttemptItem) {
                throw new QuestionReportException('QUESTION_REPORT_NOT_FOUND', 'Attempt atau soal tidak ditemukan.', 404);
            }
            $item->loadMissing('subtest.publicationSubtest');
            $subtest = $item->subtest;
            if ($subtest->status !== ExamAttemptSubtestStatus::Active || (int) $subtest->current_position !== (int) $item->display_order) {
                throw new QuestionReportException('QUESTION_REPORT_NOT_FOUND', 'Soal aktif tidak ditemukan.', 404);
            }
            if ($locked->expires_at <= now() || ($subtest->expires_at !== null && $subtest->expires_at <= now())) {
                throw new QuestionReportException('EXAM_ATTEMPT_EXPIRED', 'Waktu tryout telah berakhir.', 410);
            }

            $duplicate = QuestionReport::query()->where('user_id', $user->getKey())->where('exam_attempt_id', $locked->getKey())->where('exam_attempt_item_id', $item->getKey())->whereIn('status', [QuestionReportStatus::Open->value, QuestionReportStatus::UnderReview->value, QuestionReportStatus::NeedsContentFix->value])->lockForUpdate()->first();
            if ($duplicate instanceof QuestionReport) {
                throw new QuestionReportException('QUESTION_REPORT_ALREADY_OPEN', 'Soal ini sudah memiliki laporan aktif.', 409);
            }

            $locked->loadMissing('publication');
            $report = QuestionReport::query()->create([
                'user_id' => $user->getKey(), 'season_id' => $locked->publication->season_id, 'stage_id' => $locked->publication->stage_id,
                'exam_set_id' => $locked->exam_set_id, 'exam_subtest_id' => $subtest->publicationSubtest->source_subtest_id,
                'exam_attempt_id' => $locked->getKey(), 'exam_attempt_item_id' => $item->getKey(), 'question_version_id' => $item->question_version_id,
                'reason_text' => $reason, 'status' => QuestionReportStatus::Open,
                'reported_remaining_seconds' => (int) max(0, floor(now()->diffInSeconds($locked->expires_at, false))),
                'presentation_snapshot' => ['item_public_id' => $item->public_id, 'position' => (int) $item->display_order, 'option_order' => $item->option_order],
                'request_id' => $requestId,
            ]);
            QuestionReportEvent::query()->create(['question_report_id' => $report->getKey(), 'actor_user_id' => $user->getKey(), 'event_type' => 'report.created', 'to_status' => QuestionReportStatus::Open->value, 'request_id' => $requestId, 'created_at' => now()]);

            return $report;
        });
    }
}
