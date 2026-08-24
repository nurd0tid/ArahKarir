<?php

namespace App\Services\Exam;

use App\Contracts\Exam\QuestionTypeHandler;
use App\Enums\QuestionType;

final class ShortTextExactHandler implements QuestionTypeHandler
{
    public function type(): QuestionType
    {
        return QuestionType::ShortTextExact;
    }

    public function renderer(): string
    {
        return 'short-text-exact';
    }

    /** @return list<string> */
    public function validateDefinition(array $d): array
    {
        $accepted = $d['accepted_answers'] ?? null;

        return is_array($accepted) && $accepted !== [] && count(array_filter($accepted, fn (mixed $value): bool => is_string($value) && trim($value) !== '')) === count($accepted)
            ? []
            : ['accepted_answers wajib berupa daftar teks yang terisi.'];
    }

    public function normalizeAnswer(mixed $a): mixed
    {
        return is_string($a) ? mb_strtolower(preg_replace('/\s+/u', ' ', trim($a)) ?? '') : null;
    }

    public function score(mixed $a, array $k): float
    {
        $v = $this->normalizeAnswer($a);
        $accepted = array_map(fn ($x) => $this->normalizeAnswer($x), $k['accepted_answers'] ?? []);

        return $v !== null && in_array($v, $accepted, true) ? 1.0 : 0.0;
    }
}
