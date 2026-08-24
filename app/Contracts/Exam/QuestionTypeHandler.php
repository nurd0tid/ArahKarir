<?php

namespace App\Contracts\Exam;

use App\Enums\QuestionType;

interface QuestionTypeHandler
{
    public function type(): QuestionType;

    public function renderer(): string;

    /**
     * @param  array<string, mixed>  $definition
     * @return list<string>
     */
    public function validateDefinition(array $definition): array;

    public function normalizeAnswer(mixed $answer): mixed;

    /** @param array<string,mixed> $key */
    public function score(mixed $answer, array $key): float;
}
