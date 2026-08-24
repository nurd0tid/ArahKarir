<?php

namespace App\Services\Exam;

use App\Contracts\Exam\QuestionTypeHandler;
use App\Enums\QuestionType;

final class TriStateHandler implements QuestionTypeHandler
{
    private const VALUES = ['true', 'false', 'indeterminate'];

    public function type(): QuestionType
    {
        return QuestionType::TriStateStatement;
    }

    public function renderer(): string
    {
        return 'tri-state-statement';
    }

    /** @return list<string> */
    public function validateDefinition(array $d): array
    {
        return in_array($d['correct_value'] ?? null, self::VALUES, true) ? [] : ['correct_value tri-state tidak valid.'];
    }

    public function normalizeAnswer(mixed $a): mixed
    {
        return is_string($a) && in_array($a, self::VALUES, true) ? $a : null;
    }

    public function score(mixed $a, array $k): float
    {
        return $this->normalizeAnswer($a) === ($k['value'] ?? null) ? 1.0 : 0.0;
    }
}
