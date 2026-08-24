<?php

namespace App\Services\Learning;

use App\Data\Learning\StageProgressionSnapshot;
use App\Enums\ExamAttemptStatus;
use App\Enums\MemberStageProgressStatus;
use App\Enums\StageStatus;
use App\Models\ExamAttempt;
use App\Models\MemberStageProgression;
use App\Models\Season;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class MemberStageProgressionService
{
    public function snapshot(User $user, Season $season): StageProgressionSnapshot
    {
        $stages = Stage::query()->whereBelongsTo($season)->where('status', StageStatus::Active)->orderBy('display_order')->get();
        $records = MemberStageProgression::query()->whereBelongsTo($user)->whereBelongsTo($season)->get()->keyBy('stage_id');
        $states = [];
        $completed = 0;
        $currentStageId = $stages->first(
            fn (Stage $stage): bool => $records->get($stage->getKey())?->status !== MemberStageProgressStatus::Completed,
        )?->getKey();

        foreach ($stages as $stage) {
            $record = $records->get($stage->getKey());
            if ($record?->status === MemberStageProgressStatus::Completed) {
                $completed++;
                $states[(int) $stage->getKey()] = ['status' => 'completed', 'label' => 'Tahap selesai', 'tone' => 'success', 'best_score' => $record->best_score === null ? null : (float) $record->best_score];

                continue;
            }
            if ($stage->getKey() === $currentStageId) {
                $states[(int) $stage->getKey()] = ['status' => 'current', 'label' => 'Fokus saat ini', 'tone' => 'info', 'best_score' => $record?->best_score === null ? null : (float) $record->best_score];

                continue;
            }
            $states[(int) $stage->getKey()] = ['status' => 'upcoming', 'label' => 'Tahap berikutnya', 'tone' => 'neutral', 'best_score' => $record?->best_score === null ? null : (float) $record->best_score];
        }

        return new StageProgressionSnapshot($states, $stages->isNotEmpty() && $completed === $stages->count(), $completed, $stages->count());
    }

    public function recordFinalizedAttempt(User $user, ExamAttempt $attempt): void
    {
        $attempt->loadMissing('examSet.stage');
        $exam = $attempt->examSet;
        $stage = $exam?->stage;
        if (! $stage instanceof Stage || $exam->required_feature_id === null || $attempt->status === ExamAttemptStatus::Invalidated || $attempt->normalized_score === null) {
            return;
        }

        DB::transaction(function () use ($user, $attempt, $stage): void {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $previousStageIds = Stage::query()
                ->where('season_id', $stage->season_id)
                ->where('status', StageStatus::Active)
                ->where('display_order', '<', $stage->display_order)
                ->pluck('id');
            if ($previousStageIds->isNotEmpty()) {
                $completedPreviousCount = MemberStageProgression::query()
                    ->where('user_id', $user->getKey())
                    ->where('season_id', $stage->season_id)
                    ->whereIn('stage_id', $previousStageIds)
                    ->where('status', MemberStageProgressStatus::Completed)
                    ->count();
                if ($completedPreviousCount !== $previousStageIds->count()) {
                    return;
                }
            }

            $passingScore = (float) data_get($stage->metadata, 'progression.passing_score', config('learning.stage_progression.passing_score', 70));
            $bestScore = (float) ExamAttempt::query()
                ->whereBelongsTo($user)
                ->whereIn('status', [ExamAttemptStatus::Submitted, ExamAttemptStatus::FinishedEarly, ExamAttemptStatus::AutoSubmitted])
                ->whereHas('examSet', fn ($query) => $query->whereBelongsTo($stage)->whereNotNull('required_feature_id'))
                ->max('normalized_score');
            $qualifyingAttempts = ExamAttempt::query()
                ->whereBelongsTo($user)
                ->whereIn('status', [ExamAttemptStatus::Submitted, ExamAttemptStatus::FinishedEarly, ExamAttemptStatus::AutoSubmitted])
                ->where('normalized_score', '>=', $passingScore)
                ->whereHas('examSet', fn ($query) => $query->whereBelongsTo($stage)->whereNotNull('required_feature_id'))
                ->count();

            $progress = MemberStageProgression::query()->where('user_id', $user->getKey())->where('season_id', $stage->season_id)->where('stage_id', $stage->getKey())->lockForUpdate()->first();
            $progress ??= new MemberStageProgression(['user_id' => $user->getKey(), 'season_id' => $stage->season_id, 'stage_id' => $stage->getKey(), 'status' => MemberStageProgressStatus::Current, 'started_at' => $attempt->started_at]);
            $progress->best_score = number_format(max((float) ($progress->best_score ?? 0), $bestScore), 3, '.', '');
            $progress->qualifying_attempts = $qualifyingAttempts;

            if ($bestScore >= $passingScore) {
                $progress->status = MemberStageProgressStatus::Completed;
                $progress->completed_at ??= $attempt->submitted_at ?? now();
                $progress->completed_by_attempt_id ??= $attempt->getKey();
            }
            $progress->save();

            if ($progress->status !== MemberStageProgressStatus::Completed) {
                return;
            }
            $next = Stage::query()->where('season_id', $stage->season_id)->where('status', StageStatus::Active)->where('display_order', '>', $stage->display_order)->orderBy('display_order')->first();
            if (! $next instanceof Stage) {
                return;
            }
            MemberStageProgression::query()->firstOrCreate(
                ['user_id' => $user->getKey(), 'season_id' => $stage->season_id, 'stage_id' => $next->getKey()],
                ['status' => MemberStageProgressStatus::Current, 'started_at' => now()],
            );
        });
    }
}
