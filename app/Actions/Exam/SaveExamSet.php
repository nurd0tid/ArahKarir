<?php

namespace App\Actions\Exam;

use App\Data\ExamSetDefinition;
use App\Enums\ExamAccessMode;
use App\Enums\ExamSetStatus;
use App\Enums\RankingAttemptPolicy;
use App\Models\ExamAuditEvent;
use App\Models\ExamSet;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SaveExamSet
{
    public function execute(?ExamSet $exam, ExamSetDefinition $definition, User $actor, ?string $requestId = null): ExamSet
    {
        $permission = $exam === null ? 'exams.create' : 'exams.update';
        if (! $actor->can($permission)) {
            throw new AuthorizationException('Tidak diizinkan menyimpan exam set.');
        }
        $this->validate($definition);

        return DB::transaction(function () use ($exam, $definition, $actor, $requestId): ExamSet {
            $target = $exam === null ? new ExamSet : ExamSet::query()->whereKey($exam->getKey())->lockForUpdate()->firstOrFail();
            $action = $target->exists ? 'exam.updated' : 'exam.created';
            $target->fill(['season_id' => $definition->season->getKey(), 'stage_id' => $definition->stage->getKey(), 'required_feature_id' => $definition->requiredFeature?->getKey(), 'code' => trim($definition->code), 'title' => trim($definition->title), 'slug' => trim($definition->slug), 'summary' => $definition->summary, 'exam_kind' => $definition->kind, 'access_mode' => $definition->accessMode, 'duration_seconds' => $definition->durationSeconds, 'available_from' => $definition->availableFrom, 'available_until' => $definition->availableUntil, 'max_attempts' => $definition->maxAttempts, 'ranking_attempt_policy' => $definition->rankingAttemptPolicy, 'result_visibility' => $definition->resultVisibility, 'review_visibility' => $definition->reviewVisibility, 'shuffle_questions' => $definition->shuffleQuestions, 'shuffle_options' => $definition->shuffleOptions, 'ranking_eligible' => $definition->rankingEligible, 'scoring_version' => trim($definition->scoringVersion)]);
            if (! $target->exists) {
                $target->forceFill(['status' => ExamSetStatus::Draft, 'created_by' => $actor->getKey()]);
            }
            $target->save();
            ExamAuditEvent::query()->create(['exam_set_id' => $target->getKey(), 'actor_user_id' => $actor->getKey(), 'action' => $action, 'request_id' => $requestId, 'safe_metadata' => ['code' => $target->code, 'stage_id' => $target->stage_id], 'created_at' => now()]);

            return $target;
        });
    }

    private function validate(ExamSetDefinition $definition): void
    {
        if ($definition->stage->season_id !== $definition->season->getKey()) {
            throw new InvalidArgumentException('Stage tidak berada pada season yang dipilih.');
        }
        if (trim($definition->code) === '' || trim($definition->title) === '' || trim($definition->slug) === '' || trim($definition->scoringVersion) === '') {
            throw new InvalidArgumentException('Code, title, slug, dan scoring version wajib diisi.');
        }
        if ($definition->durationSeconds < 1 || ($definition->maxAttempts !== null && $definition->maxAttempts < 1)) {
            throw new InvalidArgumentException('Duration/max attempts tidak valid.');
        }
        if ($definition->availableFrom !== null && $definition->availableUntil !== null && $definition->availableUntil <= $definition->availableFrom) {
            throw new InvalidArgumentException('Availability window tidak valid.');
        }
        if (($definition->accessMode === ExamAccessMode::Free) !== ($definition->requiredFeature === null)) {
            throw new InvalidArgumentException('Access mode dan entitlement feature tidak konsisten.');
        }
        if ($definition->rankingEligible !== ($definition->rankingAttemptPolicy !== RankingAttemptPolicy::None)) {
            throw new InvalidArgumentException('Ranking eligibility dan policy tidak konsisten.');
        }
    }
}
