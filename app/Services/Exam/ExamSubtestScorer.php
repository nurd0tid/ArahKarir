<?php

namespace App\Services\Exam;

use App\Models\ExamAnswer;
use App\Models\ExamAttemptSubtest;

final readonly class ExamSubtestScorer
{
    public function __construct(private QuestionTypeRegistry $types, private QuestionAnswerKeyService $keys) {}

    /** @return array{final_score: float, max_score: float, normalized_score: float, correct_count: int, wrong_count: int, unanswered_count: int} */
    public function score(ExamAttemptSubtest $subtest): array
    {
        $subtest->loadMissing(['items.questionVersion.question', 'items.answer']);
        $score = 0.0;
        $max = 0.0;
        $correct = 0;
        $wrong = 0;
        $unanswered = 0;

        foreach ($subtest->items as $item) {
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

        return [
            'final_score' => $score,
            'max_score' => $max,
            'normalized_score' => $max > 0 ? round(max(0, $score) / $max * 100, 3) : 0,
            'correct_count' => $correct,
            'wrong_count' => $wrong,
            'unanswered_count' => $unanswered,
        ];
    }
}
