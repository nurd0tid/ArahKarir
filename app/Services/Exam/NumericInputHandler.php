<?php

namespace App\Services\Exam;

use App\Contracts\Exam\QuestionTypeHandler;
use App\Enums\QuestionType;

final class NumericInputHandler implements QuestionTypeHandler
{
    public function type(): QuestionType
    {
        return QuestionType::NumericInput;
    }

    public function renderer(): string
    {
        return 'numeric-input';
    }

    /** @return list<string> */
    public function validateDefinition(array $d): array
    {
        return is_numeric($d['correct_value'] ?? null) && is_numeric($d['tolerance'] ?? 0) && (float) ($d['tolerance'] ?? 0) >= 0
            ? []
            : ['Nilai numerik/tolerance tidak valid.'];
    }

    public function normalizeAnswer(mixed $a): mixed
    {
        return is_numeric($a) ? (float) $a : null;
    }

    public function score(mixed $a, array $k): float
    {
        $v = $this->normalizeAnswer($a);

        return $v !== null && abs($v - (float) ($k['value'] ?? INF)) <= (float) ($k['tolerance'] ?? 0) ? 1.0 : 0.0;
    }
}
