<?php

namespace App\Actions\Exam;

use App\Enums\ExamSetStatus;
use App\Models\ExamAuditEvent;
use App\Models\ExamPublication;
use App\Models\ExamSet;
use App\Models\User;
use App\Services\Exam\ExamSetPublicationValidator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final readonly class PublishExamSet
{
    public function __construct(private ExamSetPublicationValidator $validator) {}

    public function execute(ExamSet $exam, User $actor, ?string $requestId = null): ExamPublication
    {
        if (! $actor->can('exams.publish')) {
            throw new AuthorizationException('Tidak diizinkan memublikasikan exam.');
        }

        return DB::transaction(function () use ($exam, $actor, $requestId): ExamPublication {
            $locked = ExamSet::query()->whereKey($exam->getKey())->lockForUpdate()->firstOrFail();
            $plan = $this->validator->validate($locked);
            $revision = ((int) $locked->publications()->max('revision_no')) + 1;
            $publication = ExamPublication::query()->create([
                'exam_set_id' => $locked->getKey(),
                'season_id' => $locked->season_id,
                'stage_id' => $locked->stage_id,
                'required_feature_id' => $locked->required_feature_id,
                'revision_no' => $revision,
                'code' => $locked->code,
                'title' => $locked->title,
                'slug' => $locked->slug,
                'summary' => $locked->summary,
                'exam_kind' => $locked->exam_kind,
                'access_mode' => $locked->access_mode,
                'duration_seconds' => $locked->duration_seconds,
                'available_from' => $locked->available_from,
                'available_until' => $locked->available_until,
                'max_attempts' => $locked->max_attempts,
                'ranking_attempt_policy' => $locked->ranking_attempt_policy,
                'result_visibility' => $locked->result_visibility,
                'review_visibility' => $locked->review_visibility,
                'shuffle_questions' => $locked->shuffle_questions,
                'shuffle_options' => $locked->shuffle_options,
                'ranking_eligible' => $locked->ranking_eligible,
                'scoring_version' => $locked->scoring_version,
                'configuration_snapshot' => $this->snapshot($locked),
                'general_instruction_version_id' => $plan->generalInstruction->getKey(),
                'published_by' => $actor->getKey(),
                'published_at' => now(),
            ]);

            foreach ($locked->subtests as $subtest) {
                $publishedSubtest = $publication->subtests()->create(['source_subtest_id' => $subtest->getKey(), 'instruction_version_id' => $plan->subtestInstructions[(int) $subtest->getKey()]->getKey(), 'category_id' => $subtest->category_id, 'code' => $subtest->code, 'title' => $subtest->title, 'display_order' => $subtest->display_order, 'duration_seconds' => $subtest->duration_seconds, 'navigation_mode' => $subtest->navigation_mode, 'question_limit' => $subtest->question_limit, 'is_required' => $subtest->is_required]);
                foreach ($subtest->items as $item) {
                    $publishedSubtest->items()->create(['question_version_id' => $item->question_version_id, 'base_order' => $item->base_order, 'points_correct' => $item->points_correct, 'points_wrong' => $item->points_wrong, 'points_unanswered' => $item->points_unanswered]);
                }
            }

            $locked->forceFill(['status' => ExamSetStatus::Published, 'current_revision' => $revision])->save();
            ExamAuditEvent::query()->create(['exam_set_id' => $locked->getKey(), 'exam_publication_id' => $publication->getKey(), 'actor_user_id' => $actor->getKey(), 'action' => 'exam.published', 'request_id' => $requestId, 'safe_metadata' => ['revision_no' => $revision, 'subtest_count' => $locked->subtests->count(), 'item_count' => $locked->subtests->sum(fn ($subtest): int => $subtest->items->count())], 'created_at' => now()]);

            return $publication;
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(ExamSet $exam): array
    {
        return ['code' => $exam->code, 'title' => $exam->title, 'summary' => $exam->summary, 'exam_kind' => $exam->exam_kind->value, 'access_mode' => $exam->access_mode->value, 'required_feature_id' => $exam->required_feature_id, 'duration_seconds' => $exam->duration_seconds, 'available_from' => $exam->available_from?->toISOString(), 'available_until' => $exam->available_until?->toISOString(), 'max_attempts' => $exam->max_attempts, 'ranking_attempt_policy' => $exam->ranking_attempt_policy->value, 'result_visibility' => $exam->result_visibility->value, 'review_visibility' => $exam->review_visibility->value, 'shuffle_questions' => $exam->shuffle_questions, 'shuffle_options' => $exam->shuffle_options, 'ranking_eligible' => $exam->ranking_eligible, 'scoring_version' => $exam->scoring_version];
    }
}
