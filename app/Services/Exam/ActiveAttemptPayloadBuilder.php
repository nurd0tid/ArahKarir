<?php

namespace App\Services\Exam;

use App\Enums\ExamAttemptSubtestStatus;
use App\Enums\ExamNavigationMode;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptItem;
use App\Models\ExamAttemptSubtest;
use App\Models\QuestionOption;
use LogicException;

final readonly class ActiveAttemptPayloadBuilder
{
    public function __construct(private ActiveQuestionPayloadBuilder $questions) {}

    /** @return array<string, mixed> */
    public function build(ExamAttempt $attempt): array
    {
        $attempt->loadMissing(['publication', 'subtests.publicationSubtest', 'subtests.items.questionVersion.question', 'subtests.items.questionVersion.options', 'subtests.items.answer']);
        $subtest = $attempt->subtests->first(fn (ExamAttemptSubtest $candidate): bool => $candidate->status === ExamAttemptSubtestStatus::Active);
        if (! $subtest instanceof ExamAttemptSubtest) {
            throw new LogicException('Active attempt must have one active subtest snapshot.');
        }
        $allItems = $subtest->items;
        $currentPosition = (int) $subtest->current_position;
        $highestPosition = (int) $subtest->highest_position;
        $currentAnswered = $allItems->firstWhere('display_order', $currentPosition)?->answer instanceof ExamAnswer;
        $items = $allItems->filter(fn (ExamAttemptItem $item): bool => $this->mayReadContent($subtest->navigation_mode, (int) $item->display_order, $currentPosition, $highestPosition))->map(function (ExamAttemptItem $item): array {
            $payload = $this->questions->build($item->questionVersion);
            $options = $payload['options'] ?? [];
            $byId = collect(is_array($options) ? $options : [])->keyBy('id');
            $payload['options'] = collect($item->option_order)->map(fn (string $id): mixed => $byId->get($id))->filter()->values()->all();
            $answer = $item->answer;
            $stored = $answer instanceof ExamAnswer ? $answer->getAttribute('answer_json') : null;
            $storedValue = is_array($stored) ? ($stored['value'] ?? null) : null;
            $publicAnswer = $this->publicAnswer($item->questionVersion->options, $storedValue);

            return ['item_id' => $item->public_id, 'position' => (int) $item->display_order, 'question' => $payload, 'answer' => $publicAnswer, 'client_seq' => $answer instanceof ExamAnswer ? (int) $answer->client_seq : 0];
        })->values()->all();

        $navigator = $allItems->map(fn (ExamAttemptItem $item): array => [
            'item_id' => $item->public_id,
            'position' => (int) $item->display_order,
            'answered' => $item->answer instanceof ExamAnswer,
            'current' => (int) $item->display_order === $currentPosition,
            'accessible' => $this->mayNavigateTo($subtest->navigation_mode, (int) $item->display_order, $currentPosition, $highestPosition, $currentAnswered),
        ])->values()->all();

        return ['mode' => 'active', 'attempt_id' => $attempt->public_id, 'status' => $attempt->status->value, 'attempt_no' => (int) $attempt->attempt_no, 'exam' => ['id' => $attempt->publication->public_id, 'title' => $attempt->publication->title], 'server_time' => now()->utc()->toIso8601String(), 'started_at' => $attempt->started_at->toISOString(), 'expires_at' => $attempt->expires_at->toISOString(), 'remaining_seconds' => (int) max(0, floor(now()->diffInSeconds($attempt->expires_at, false))), 'subtest' => ['id' => $subtest->public_id, 'title' => $subtest->publicationSubtest->title, 'navigation_mode' => $subtest->navigation_mode->value, 'started_at' => $subtest->started_at?->toISOString(), 'expires_at' => $subtest->expires_at?->toISOString(), 'answered_count' => (int) $subtest->answered_count, 'question_count' => (int) $subtest->question_count, 'current_position' => $currentPosition, 'highest_position' => $highestPosition, 'can_previous' => $currentPosition > 1 && $subtest->navigation_mode !== ExamNavigationMode::SequentialNoBacktrack, 'can_next' => $currentPosition < (int) $subtest->question_count && ($subtest->navigation_mode === ExamNavigationMode::Free || $currentAnswered)], 'navigator' => $navigator, 'items' => $items];
    }

    private function mayReadContent(ExamNavigationMode $mode, int $position, int $current, int $highest): bool
    {
        return match ($mode) {
            ExamNavigationMode::Free => true,
            ExamNavigationMode::SequentialAnswerRequired => $position <= $highest,
            ExamNavigationMode::SequentialNoBacktrack => $position === $current,
        };
    }

    private function mayNavigateTo(ExamNavigationMode $mode, int $position, int $current, int $highest, bool $currentAnswered): bool
    {
        return match ($mode) {
            ExamNavigationMode::Free => true,
            ExamNavigationMode::SequentialAnswerRequired => $position <= $highest || ($position === $current + 1 && $currentAnswered),
            ExamNavigationMode::SequentialNoBacktrack => $position === $current || ($position === $current + 1 && $currentAnswered),
        };
    }

    /** @param iterable<int, QuestionOption> $options */
    private function publicAnswer(iterable $options, mixed $stored): mixed
    {
        $byKey = collect($options)->mapWithKeys(fn ($option): array => [(string) $option->option_key => (string) $option->public_id]);
        if (is_array($stored)) {
            return collect($stored)->map(fn (mixed $key): ?string => is_scalar($key) ? $byKey->get((string) $key) : null)->filter()->values()->all();
        }

        return is_scalar($stored) ? ($byKey->get((string) $stored) ?? $stored) : $stored;
    }
}
