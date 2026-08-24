<?php

namespace App\Actions\Exam;

use App\Data\Exam\SavedAnswerResult;
use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptSubtestStatus;
use App\Enums\QuestionType;
use App\Exceptions\ExamAttemptException;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptEvent;
use App\Models\ExamAttemptItem;
use App\Models\QuestionOption;
use App\Models\User;
use App\Services\Exam\QuestionTypeRegistry;
use Illuminate\Support\Facades\DB;

final readonly class SaveExamAnswer
{
    public function __construct(private QuestionTypeRegistry $types) {}

    public function execute(User $user, ExamAttempt $attempt, ExamAttemptItem $item, mixed $incomingAnswer, int $clientSeq, ?string $requestId = null): SavedAnswerResult
    {
        if ($clientSeq < 0) {
            throw new ExamAttemptException('EXAM_ANSWER_INVALID', 'Urutan jawaban tidak valid.', 422);
        }

        return DB::transaction(function () use ($user, $attempt, $item, $incomingAnswer, $clientSeq, $requestId): SavedAnswerResult {
            $lockedAttempt = ExamAttempt::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedAttempt->user_id !== $user->getKey() || $item->exam_attempt_id !== $lockedAttempt->getKey()) {
                throw new ExamAttemptException('RESOURCE_NOT_FOUND', 'Item attempt tidak ditemukan.', 404);
            }
            if ($lockedAttempt->status !== ExamAttemptStatus::Active) {
                throw new ExamAttemptException('EXAM_ATTEMPT_FINALIZED', 'Attempt telah difinalisasi.', 409);
            }
            $item->loadMissing(['subtest', 'questionVersion.question', 'questionVersion.options']);
            if ($item->subtest->status !== ExamAttemptSubtestStatus::Active || $lockedAttempt->expires_at <= now() || ($item->subtest->expires_at !== null && $item->subtest->expires_at <= now())) {
                throw new ExamAttemptException('EXAM_ATTEMPT_EXPIRED', 'Waktu tryout telah berakhir.', 410, ['attempt_id' => $lockedAttempt->public_id]);
            }

            $normalized = $this->normalize($item, $incomingAnswer);
            $answer = ExamAnswer::query()->where('attempt_item_id', $item->getKey())->lockForUpdate()->first();
            if ($answer instanceof ExamAnswer) {
                $stored = $answer->getAttribute('answer_json');
                $storedValue = is_array($stored) ? ($stored['value'] ?? null) : null;
                if ($clientSeq < (int) $answer->client_seq) {
                    throw new ExamAttemptException('EXAM_STALE_ANSWER_REJECTED', 'Jawaban lama ditolak.', 409, ['client_seq' => (int) $answer->client_seq, 'answer' => $storedValue]);
                }
                if ($clientSeq === (int) $answer->client_seq) {
                    if ($storedValue !== $normalized) {
                        throw new ExamAttemptException('EXAM_ANSWER_SAVE_CONFLICT', 'Urutan yang sama membawa jawaban berbeda.', 409, ['client_seq' => (int) $answer->client_seq, 'answer' => $storedValue]);
                    }

                    return new SavedAnswerResult((int) $answer->client_seq, $this->publicAnswer($item, $storedValue), true, (int) $item->subtest->answered_count);
                }
            }

            ExamAnswer::query()->updateOrCreate(['attempt_item_id' => $item->getKey()], ['exam_attempt_id' => $lockedAttempt->getKey(), 'answer_json' => ['value' => $normalized], 'client_seq' => $clientSeq, 'saved_at' => now(), 'scored_at' => null, 'awarded_points' => null, 'is_correct' => null]);
            $answeredCount = ExamAnswer::query()->where('exam_attempt_id', $lockedAttempt->getKey())->whereHas('item', fn ($query) => $query->where('attempt_subtest_id', $item->attempt_subtest_id))->count();
            $item->subtest->forceFill(['answered_count' => $answeredCount])->save();
            ExamAttemptEvent::query()->create(['exam_attempt_id' => $lockedAttempt->getKey(), 'actor_user_id' => $user->getKey(), 'event_type' => 'answer.saved', 'request_id' => $requestId, 'safe_metadata' => ['attempt_item_id' => $item->getKey(), 'client_seq' => $clientSeq], 'created_at' => now()]);

            return new SavedAnswerResult($clientSeq, $this->publicAnswer($item, $normalized), false, $answeredCount);
        });
    }

    private function normalize(ExamAttemptItem $item, mixed $answer): mixed
    {
        $type = $item->questionVersion->question->typeValue();
        if (in_array($type, [QuestionType::SingleChoice, QuestionType::PassageSingleChoice, QuestionType::ImageSingleChoice, QuestionType::SpeedItem], true)) {
            $option = is_string($answer) ? $item->questionVersion->options->firstWhere('public_id', $answer) : null;
            if (! $option instanceof QuestionOption || ! in_array($answer, $item->option_order, true)) {
                throw new ExamAttemptException('EXAM_ANSWER_INVALID', 'Pilihan jawaban tidak valid.', 422);
            }
            $answer = (string) $option->option_key;
        } elseif ($type === QuestionType::MultipleChoice) {
            if (! is_array($answer)) {
                throw new ExamAttemptException('EXAM_ANSWER_INVALID', 'Pilihan jawaban tidak valid.', 422);
            }
            $keys = [];
            foreach ($answer as $publicId) {
                $option = is_string($publicId) ? $item->questionVersion->options->firstWhere('public_id', $publicId) : null;
                if (! $option instanceof QuestionOption || ! in_array($publicId, $item->option_order, true)) {
                    throw new ExamAttemptException('EXAM_ANSWER_INVALID', 'Pilihan jawaban tidak valid.', 422);
                }
                $keys[] = (string) $option->option_key;
            }
            $answer = $keys;
        }

        $normalized = $this->types->for($type)->normalizeAnswer($answer);
        if ($normalized === null || $normalized === []) {
            throw new ExamAttemptException('EXAM_ANSWER_INVALID', 'Jawaban tidak valid.', 422);
        }

        return $normalized;
    }

    private function publicAnswer(ExamAttemptItem $item, mixed $stored): mixed
    {
        $byKey = $item->questionVersion->options->mapWithKeys(
            fn (QuestionOption $option): array => [(string) $option->option_key => (string) $option->public_id],
        );
        if (is_array($stored)) {
            return collect($stored)->map(fn (mixed $key): ?string => is_scalar($key) ? $byKey->get((string) $key) : null)->filter()->values()->all();
        }

        return is_scalar($stored) ? ($byKey->get((string) $stored) ?? $stored) : $stored;
    }
}
