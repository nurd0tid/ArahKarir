<?php

namespace App\Actions\Exam;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamRegradeRun;
use App\Models\QuestionReport;
use App\Models\QuestionReportEvent;
use App\Models\QuestionVersion;
use App\Models\User;
use App\Services\Exam\QuestionAnswerKeyService;
use App\Services\Exam\QuestionTypeRegistry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class RegradeExamAttempt
{
    public function __construct(private QuestionTypeRegistry $types, private QuestionAnswerKeyService $keys) {}

    public function execute(User $actor, QuestionReport $report, string $reason, ?string $requestId = null): ExamRegradeRun
    {
        if (! $actor->can('exam_results.regrade')) {
            throw new AuthorizationException;
        }
        $reason = Str::of(strip_tags($reason))->squish()->limit(1000, '')->toString();
        if (mb_strlen($reason) < 10) {
            throw new \InvalidArgumentException('Alasan regrade minimal 10 karakter.');
        }

        return DB::transaction(function () use ($actor, $report, $reason, $requestId): ExamRegradeRun {
            $lockedReport = QuestionReport::query()->whereKey($report->getKey())->lockForUpdate()->firstOrFail();
            $lockedReport->loadMissing(['replacementVersion.question', 'questionVersion.question']);
            $replacement = $lockedReport->replacementVersion;
            if (! $replacement instanceof QuestionVersion || $replacement->question_id !== $lockedReport->questionVersion->question_id) {
                throw new \LogicException('Regrade memerlukan replacement version dari question yang sama.');
            }
            $existing = ExamRegradeRun::query()->where('question_report_id', $lockedReport->getKey())->where('exam_attempt_id', $lockedReport->exam_attempt_id)->first();
            if ($existing instanceof ExamRegradeRun) {
                return $existing;
            }

            $attempt = ExamAttempt::query()->whereKey($lockedReport->exam_attempt_id)->lockForUpdate()->firstOrFail();
            $attempt->loadMissing(['items.questionVersion.question', 'items.answer']);
            $oldScore = (float) $attempt->final_score;
            $score = 0.0;
            $correct = 0;
            $wrong = 0;
            $unanswered = 0;
            foreach ($attempt->items as $item) {
                $answer = $item->answer;
                if (! $answer instanceof ExamAnswer) {
                    $score += (float) $item->points_unanswered;
                    $unanswered++;

                    continue;
                }
                $payload = $answer->getAttribute('answer_json');
                $value = is_array($payload) ? ($payload['value'] ?? null) : null;
                $version = $item->getKey() === $lockedReport->exam_attempt_item_id ? $replacement : $item->questionVersion;
                $fraction = $this->types->for($version->question->typeValue())->score($value, $this->keys->forScoring($version));
                $isCorrect = $fraction >= 1.0;
                $awarded = $isCorrect ? (float) $item->points_correct : (float) $item->points_wrong;
                $score += $awarded;
                $correct += $isCorrect ? 1 : 0;
                $wrong += $isCorrect ? 0 : 1;
                $answer->forceFill(['scored_at' => now(), 'awarded_points' => $awarded, 'is_correct' => $isCorrect])->save();
            }
            $max = (float) $attempt->max_score;
            $attempt->forceFill(['final_score' => $score, 'normalized_score' => $max > 0 ? round(max(0, $score) / $max * 100, 3) : 0, 'correct_count' => $correct, 'wrong_count' => $wrong, 'unanswered_count' => $unanswered])->save();
            $run = ExamRegradeRun::query()->create(['question_report_id' => $lockedReport->getKey(), 'exam_attempt_id' => $attempt->getKey(), 'actor_user_id' => $actor->getKey(), 'old_score' => $oldScore, 'new_score' => $score, 'reason' => $reason, 'request_id' => $requestId, 'created_at' => now()]);
            QuestionReportEvent::query()->create(['question_report_id' => $lockedReport->getKey(), 'actor_user_id' => $actor->getKey(), 'event_type' => 'attempt.regraded', 'from_status' => $lockedReport->status->value, 'to_status' => $lockedReport->status->value, 'notes' => $reason, 'request_id' => $requestId, 'created_at' => now()]);

            return $run;
        });
    }
}
