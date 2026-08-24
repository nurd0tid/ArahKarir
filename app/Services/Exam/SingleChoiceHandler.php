<?php

namespace App\Services\Exam;

use App\Contracts\Exam\QuestionTypeHandler;
use App\Enums\QuestionType;

final readonly class SingleChoiceHandler implements QuestionTypeHandler
{
    public function __construct(private QuestionType $questionType, private string $rendererKey) {}

    public function type(): QuestionType
    {
        return $this->questionType;
    }

    public function renderer(): string
    {
        return $this->rendererKey;
    }

    /** @return list<string> */
    public function validateDefinition(array $definition): array
    {
        $options = $definition['options'] ?? [];

        if (! is_array($options) || count($options) < 2) {
            return ['Minimal dua pilihan wajib diisi.'];
        }

        $keys = [];
        foreach ($options as $option) {
            if (! is_array($option) || ! is_string($option['key'] ?? null) || trim($option['key']) === '' || ! is_string($option['body_html'] ?? null) || trim($option['body_html']) === '') {
                return ['Setiap pilihan memerlukan key dan body_html.'];
            }
            $keys[] = $option['key'];
        }

        return count(array_unique($keys)) === count($keys) && is_string($definition['correct_option'] ?? null) && in_array($definition['correct_option'], $keys, true)
            ? []
            : ['Pilihan dan correct_option harus valid.'];
    }

    public function normalizeAnswer(mixed $answer): mixed
    {
        return is_string($answer) ? trim($answer) : null;
    }

    public function score(mixed $answer, array $key): float
    {
        return $this->normalizeAnswer($answer) === ($key['option_key'] ?? null) ? 1.0 : 0.0;
    }
}
