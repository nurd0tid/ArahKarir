<?php

namespace App\Services\Exam;

use App\Data\ExamPublicationPlan;
use App\Enums\ExamAccessMode;
use App\Enums\QuestionVersionStatus;
use App\Enums\RankingAttemptPolicy;
use App\Exceptions\ExamPublicationValidationException;
use App\Models\ExamInstructionVersion;
use App\Models\ExamSet;
use App\Models\QuestionAnswerKey;

final class ExamSetPublicationValidator
{
    public function validate(ExamSet $exam): ExamPublicationPlan
    {
        $exam->loadMissing(['subtests.category', 'subtests.items.questionVersion.question', 'subtests.items.questionVersion.options']);
        $errors = [];

        if ((int) $exam->duration_seconds <= 0) {
            $errors[] = 'Durasi exam harus lebih dari nol.';
        }
        if ($exam->available_from !== null && $exam->available_until !== null && $exam->available_until <= $exam->available_from) {
            $errors[] = 'Batas akhir availability harus setelah batas awal.';
        }
        if ($exam->max_attempts !== null && (int) $exam->max_attempts < 1) {
            $errors[] = 'Max attempts harus null atau minimal satu.';
        }
        if ($exam->access_mode === ExamAccessMode::Free && $exam->required_feature_id !== null) {
            $errors[] = 'Exam free tidak boleh mensyaratkan entitlement.';
        }
        if ($exam->access_mode === ExamAccessMode::Entitled && $exam->required_feature_id === null) {
            $errors[] = 'Exam entitled wajib memiliki feature entitlement.';
        }
        if ((bool) $exam->ranking_eligible !== ($exam->ranking_attempt_policy !== RankingAttemptPolicy::None)) {
            $errors[] = 'Ranking eligibility dan attempt policy tidak konsisten.';
        }
        if ($exam->subtests->isEmpty()) {
            $errors[] = 'Minimal satu subtest wajib tersedia.';
        }

        $general = $this->latestInstruction($exam, null);
        if ($general === null) {
            $errors[] = 'Instruksi umum published belum tersedia.';
        }

        $versionIds = [];
        $instructionMap = [];
        foreach ($exam->subtests as $subtest) {
            if ($subtest->category->season_id !== $exam->season_id || $subtest->category->stage_id !== $exam->stage_id) {
                $errors[] = "Kategori subtest {$subtest->code} tidak berada pada season/stage exam.";
            }
            if ((int) $subtest->duration_seconds <= 0 || (int) $subtest->question_limit <= 0) {
                $errors[] = "Durasi/question limit subtest {$subtest->code} tidak valid.";
            }
            if ($subtest->items->count() !== (int) $subtest->question_limit) {
                $errors[] = "Jumlah item subtest {$subtest->code} tidak sama dengan question limit.";
            }

            $instruction = $this->latestInstruction($exam, (int) $subtest->getKey());
            if ($instruction === null) {
                $errors[] = "Instruksi published subtest {$subtest->code} belum tersedia.";
            } else {
                $instructionMap[(int) $subtest->getKey()] = $instruction;
            }

            foreach ($subtest->items as $item) {
                $version = $item->questionVersion;
                $versionIds[] = (int) $version->getKey();
                if ($version->status !== QuestionVersionStatus::Published || $version->published_at === null) {
                    $errors[] = "Item {$subtest->code} harus menunjuk question version published.";
                }
                if ((float) $item->points_correct <= 0) {
                    $errors[] = "Scoring item {$subtest->code} tidak valid.";
                }
                $keys = $version->options->pluck('option_key')->all();
                if (count($keys) !== count(array_unique($keys))) {
                    $errors[] = "Option key item {$subtest->code} duplikat.";
                }
            }
        }

        if (count($versionIds) !== count(array_unique($versionIds))) {
            $errors[] = 'Question version yang sama tidak boleh dipasang dua kali dalam satu exam set.';
        }
        if ($versionIds !== [] && QuestionAnswerKey::query()->whereIn('question_version_id', $versionIds)->count() !== count($versionIds)) {
            $errors[] = 'Setiap item wajib memiliki protected answer key.';
        }

        if ($errors !== [] || $general === null) {
            throw new ExamPublicationValidationException(array_values(array_unique($errors)));
        }

        return new ExamPublicationPlan($general, $instructionMap);
    }

    private function latestInstruction(ExamSet $exam, ?int $subtestId): ?ExamInstructionVersion
    {
        return ExamInstructionVersion::query()
            ->where('exam_set_id', $exam->getKey())
            ->when($subtestId === null, fn ($query) => $query->whereNull('subtest_id'), fn ($query) => $query->where('subtest_id', $subtestId))
            ->whereNotNull('published_at')
            ->latest('version_no')
            ->first();
    }
}
