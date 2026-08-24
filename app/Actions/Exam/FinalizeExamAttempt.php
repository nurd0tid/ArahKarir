<?php

namespace App\Actions\Exam;

use App\Actions\Gamification\AwardXp;
use App\Data\Exam\FinalizedAttemptResult;
use App\Enums\ExamAttemptSubtestStatus;
use App\Enums\ExamFinalizationReason;
use App\Enums\ExamKind;
use App\Enums\XpEventType;
use App\Enums\XpSourceType;
use App\Exceptions\ExamAttemptException;
use App\Jobs\RefreshLeaderboardsForAttempt;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptEvent;
use App\Models\User;
use App\Services\Exam\QuestionAnswerKeyService;
use App\Services\Exam\QuestionTypeRegistry;
use App\Services\Learning\MemberStageProgressionService;
use Illuminate\Support\Facades\DB;

final readonly class FinalizeExamAttempt
{
    public function __construct(private QuestionTypeRegistry $types, private QuestionAnswerKeyService $keys, private AwardXp $awardXp, private MemberStageProgressionService $stageProgressions) {}

    public function execute(User $user, ExamAttempt $attempt, ExamFinalizationReason $reason, ?string $requestId = null): FinalizedAttemptResult
    {
        return DB::transaction(function () use ($user, $attempt, $reason, $requestId): FinalizedAttemptResult {
            $locked = ExamAttempt::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->user_id !== $user->getKey()) {
                throw new ExamAttemptException('RESOURCE_NOT_FOUND', 'Attempt tidak ditemukan.', 404);
            }
            if ($locked->status->finalized()) {
                return new FinalizedAttemptResult($locked, true);
            }

            $locked->loadMissing(['items.questionVersion.question', 'items.answer', 'subtests', 'publication.season', 'examSet.stage']);
            $score = 0.0;
            $max = 0.0;
            $correct = 0;
            $wrong = 0;
            $unanswered = 0;
            foreach ($locked->items as $item) {
                $max += (float) $item->points_correct;
                $answer = $item->answer;
                if (! $answer instanceof ExamAnswer) {
                    $score += (float) $item->points_unanswered;
                    $unanswered++;

                    continue;
                }
                $payload = $answer->getAttribute('answer_json');
                $value = is_array($payload) ? ($payload['value'] ?? null) : null;
                $fraction = $this->types->for($item->questionVersion->question->typeValue())->score($value, $this->keys->forScoring($item->questionVersion));
                $isCorrect = $fraction >= 1.0;
                $awarded = $isCorrect ? (float) $item->points_correct : (float) $item->points_wrong;
                $score += $awarded;
                $correct += $isCorrect ? 1 : 0;
                $wrong += $isCorrect ? 0 : 1;
                $answer->forceFill(['scored_at' => now(), 'awarded_points' => $awarded, 'is_correct' => $isCorrect])->save();
            }

            $submittedAt = now()->toImmutable();
            $duration = (int) max(0, round($locked->started_at->diffInMilliseconds(min($submittedAt, $locked->expires_at))));
            $locked->forceFill(['status' => $reason->attemptStatus(), 'submitted_at' => $submittedAt, 'final_score' => $score, 'max_score' => $max, 'normalized_score' => $max > 0 ? round(max(0, $score) / $max * 100, 3) : 0, 'correct_count' => $correct, 'wrong_count' => $wrong, 'unanswered_count' => $unanswered, 'duration_ms' => $duration])->save();
            if ($unanswered === 0) {
                $booster = $locked->publication->exam_kind === ExamKind::Booster;
                $points = (int) config($booster ? 'gamification.awards.booster_completed' : 'gamification.awards.tryout_completed');
                $this->awardXp->execute(
                    user: $user,
                    event: $booster ? XpEventType::BoosterCompleted : XpEventType::ExamCompleted,
                    source: XpSourceType::ExamAttempt,
                    sourceId: (int) $locked->getKey(),
                    points: $points,
                    idempotencyKey: 'exam_attempt:'.$locked->public_id.':completion',
                    season: $locked->publication->season,
                    safeMetadata: ['exam_kind' => $locked->publication->exam_kind->value],
                );
            }
            foreach ($locked->subtests as $subtest) {
                $subtest->forceFill(['status' => $reason === ExamFinalizationReason::AutoSubmitted ? ExamAttemptSubtestStatus::AutoSubmitted : ExamAttemptSubtestStatus::Submitted, 'finalized_at' => $submittedAt])->save();
            }
            ExamAttemptEvent::query()->create(['exam_attempt_id' => $locked->getKey(), 'actor_user_id' => $user->getKey(), 'event_type' => 'attempt.'.$reason->value, 'request_id' => $requestId, 'safe_metadata' => ['correct_count' => $correct, 'wrong_count' => $wrong, 'unanswered_count' => $unanswered], 'created_at' => $submittedAt]);
            $this->stageProgressions->recordFinalizedAttempt($user, $locked);
            if ($locked->ranking_eligible_snapshot) {
                RefreshLeaderboardsForAttempt::dispatch($locked->public_id)->afterCommit();
            }

            return new FinalizedAttemptResult($locked->fresh(), false);
        });
    }
}
