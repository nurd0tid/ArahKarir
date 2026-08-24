<?php

namespace App\Services\Exam;

use App\Contracts\Exam\QuestionTypeHandler;
use App\Enums\QuestionType;

final class MultipleChoiceHandler implements QuestionTypeHandler
{
    public function type(): QuestionType
    {
        return QuestionType::MultipleChoice;
    }

    public function renderer(): string
    {
        return 'multiple-choice';
    }

    /** @return list<string> */
    public function validateDefinition(array $d): array
    {
        $options = $d['options'] ?? null;
        $correct = $d['correct_options'] ?? null;
        if (! is_array($options) || count($options) < 2 || ! is_array($correct) || $correct === []) {
            return ['Pilihan dan correct_options wajib berupa daftar.'];
        }

        $keys = [];
        foreach ($options as $option) {
            if (! is_array($option) || ! is_string($option['key'] ?? null) || trim($option['key']) === '' || ! is_string($option['body_html'] ?? null) || trim($option['body_html']) === '') {
                return ['Setiap pilihan memerlukan key dan body_html.'];
            }
            $keys[] = $option['key'];
        }

        $correctKeys = array_values(array_filter($correct, 'is_string'));

        return count($correctKeys) === count($correct) && count(array_unique($keys)) === count($keys) && array_diff($correctKeys, $keys) === []
            ? []
            : ['correct_options harus merujuk key pilihan yang valid.'];
    }

    public function normalizeAnswer(mixed $a): mixed
    {
        if (! is_array($a)) {
            return [];
        }
        $v = array_values(array_unique(array_filter($a, 'is_string')));
        sort($v);

        return $v;
    }

    public function score(mixed $a, array $k): float
    {
        $expected = $this->normalizeAnswer($k['option_keys'] ?? []);

        return $this->normalizeAnswer($a) === $expected ? 1.0 : 0.0;
    }
}
