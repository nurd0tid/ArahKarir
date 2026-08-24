<?php

namespace App\Actions\Exam;

use App\Data\Exam\AttemptStartResult;
use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptSubtestStatus;
use App\Exceptions\ExamAttemptException;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptEvent;
use App\Models\ExamAttemptSubtest;
use App\Models\ExamPublication;
use App\Models\ExamPublicationSubtest;
use App\Models\ExamSet;
use App\Models\ExamSubtest;
use App\Models\User;
use App\Services\Exam\MemberExamAccessService;
use Illuminate\Support\Facades\DB;

final readonly class StartExamAttempt
{
    public function __construct(private MemberExamAccessService $access) {}

    public function execute(User $user, ExamSet $exam, ExamSubtest $requestedSubtest, ?string $requestId = null): AttemptStartResult
    {
        $exam->loadMissing(['currentPublication.requiredFeature']);
        $publication = $exam->currentPublication;
        if (! $publication instanceof ExamPublication || ! $this->available($publication)) {
            throw new ExamAttemptException('EXAM_NOT_AVAILABLE', 'Tryout belum tersedia.', 409);
        }
        if (! $this->access->allowed($user, $publication)) {
            throw new ExamAttemptException('ENTITLEMENT_MISSING', 'Paket yang sesuai diperlukan.', 403);
        }

        return DB::transaction(function () use ($user, $exam, $requestedSubtest, $publication, $requestId): AttemptStartResult {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $publishedSubtest = ExamPublicationSubtest::query()->where('exam_publication_id', $publication->getKey())->where('source_subtest_id', $requestedSubtest->getKey())->first();
            if (! $publishedSubtest instanceof ExamPublicationSubtest) {
                throw new ExamAttemptException('EXAM_NOT_AVAILABLE', 'Subtest tidak tersedia pada publikasi aktif.', 409);
            }

            $active = ExamAttempt::query()->where('exam_publication_id', $publication->getKey())->where('user_id', $user->getKey())->where('status', ExamAttemptStatus::Active)->lockForUpdate()->first();
            if ($active instanceof ExamAttempt) {
                return $this->resume($active, $publishedSubtest, $requestId);
            }

            $attemptCount = ExamAttempt::query()->where('exam_publication_id', $publication->getKey())->where('user_id', $user->getKey())->where('status', '!=', ExamAttemptStatus::Invalidated)->count();
            if ($publication->max_attempts !== null && $attemptCount >= (int) $publication->max_attempts) {
                throw new ExamAttemptException('EXAM_ATTEMPT_LIMIT_REACHED', 'Batas attempt tryout telah tercapai.', 409, ['max_attempts' => (int) $publication->max_attempts]);
            }

            $startedAt = now()->toImmutable();
            $attempt = ExamAttempt::query()->create(['exam_set_id' => $exam->getKey(), 'exam_publication_id' => $publication->getKey(), 'user_id' => $user->getKey(), 'attempt_no' => $attemptCount + 1, 'status' => ExamAttemptStatus::Active, 'started_at' => $startedAt, 'expires_at' => $startedAt->addSeconds((int) $publication->duration_seconds), 'last_heartbeat_at' => $startedAt, 'scoring_version' => $publication->scoring_version, 'ranking_attempt_policy' => $publication->ranking_attempt_policy, 'ranking_eligible_snapshot' => $publication->ranking_eligible, 'result_visibility_snapshot' => $publication->result_visibility, 'review_visibility_snapshot' => $publication->review_visibility, 'general_instruction_version_id' => $publication->general_instruction_version_id]);
            $publication->loadMissing(['subtests.items.questionVersion.options']);
            $selected = null;
            foreach ($publication->subtests as $subtest) {
                $isSelected = $subtest->getKey() === $publishedSubtest->getKey();
                $attemptSubtest = $attempt->subtests()->create(['publication_subtest_id' => $subtest->getKey(), 'instruction_version_id' => $subtest->instruction_version_id, 'status' => $isSelected ? ExamAttemptSubtestStatus::Active : ExamAttemptSubtestStatus::Pending, 'display_order' => $subtest->display_order, 'navigation_mode' => $subtest->navigation_mode, 'started_at' => $isSelected ? $startedAt : null, 'expires_at' => $isSelected ? min($startedAt->addSeconds((int) $subtest->duration_seconds), $attempt->expires_at) : null, 'question_count' => $subtest->items->count()]);
                if ($isSelected) {
                    $selected = $attemptSubtest;
                }
                $items = $publication->shuffle_questions ? $subtest->items->shuffle()->values() : $subtest->items->values();
                foreach ($items as $index => $item) {
                    $optionIds = $item->questionVersion->options->pluck('public_id')->map(fn (mixed $id): string => (string) $id);
                    if ($publication->shuffle_options) {
                        $optionIds = $optionIds->shuffle();
                    }
                    $attemptSubtest->items()->create(['exam_attempt_id' => $attempt->getKey(), 'publication_item_id' => $item->getKey(), 'question_version_id' => $item->question_version_id, 'display_order' => $index + 1, 'option_order' => $optionIds->values()->all(), 'points_correct' => $item->points_correct, 'points_wrong' => $item->points_wrong, 'points_unanswered' => $item->points_unanswered]);
                }
            }

            if (! $selected instanceof ExamAttemptSubtest) {
                throw new ExamAttemptException('EXAM_NOT_AVAILABLE', 'Snapshot subtest gagal dibuat.', 409);
            }
            ExamAttemptEvent::query()->create(['exam_attempt_id' => $attempt->getKey(), 'actor_user_id' => $user->getKey(), 'event_type' => 'attempt.started', 'request_id' => $requestId, 'safe_metadata' => ['attempt_no' => $attemptCount + 1, 'publication_revision' => $publication->revision_no, 'selected_subtest_id' => $selected->getKey()], 'created_at' => $startedAt]);

            return new AttemptStartResult($attempt, $selected, false);
        });
    }

    private function resume(ExamAttempt $attempt, ExamPublicationSubtest $requested, ?string $requestId): AttemptStartResult
    {
        if ($attempt->expires_at <= now()) {
            throw new ExamAttemptException('EXAM_ATTEMPT_EXPIRED', 'Waktu tryout telah berakhir.', 410, ['attempt_id' => $attempt->public_id]);
        }
        $activeSubtest = $attempt->subtests()->where('status', ExamAttemptSubtestStatus::Active)->first();
        if (! $activeSubtest instanceof ExamAttemptSubtest || $activeSubtest->publication_subtest_id !== $requested->getKey()) {
            throw new ExamAttemptException('EXAM_ATTEMPT_IN_PROGRESS', 'Attempt lain masih berlangsung.', 409, ['attempt_id' => $attempt->public_id]);
        }
        ExamAttemptEvent::query()->create(['exam_attempt_id' => $attempt->getKey(), 'actor_user_id' => $attempt->user_id, 'event_type' => 'attempt.resumed', 'request_id' => $requestId, 'safe_metadata' => ['subtest_id' => $activeSubtest->getKey()], 'created_at' => now()]);

        return new AttemptStartResult($attempt, $activeSubtest, true);
    }

    private function available(ExamPublication $publication): bool
    {
        return ($publication->available_from === null || $publication->available_from <= now()) && ($publication->available_until === null || $publication->available_until > now());
    }
}
