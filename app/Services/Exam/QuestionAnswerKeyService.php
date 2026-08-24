<?php

namespace App\Services\Exam;

use App\Models\QuestionAnswerKey;
use App\Models\QuestionVersion;

final class QuestionAnswerKeyService
{
    /** @return array<string,mixed> */
    public function forScoring(QuestionVersion $version): array
    {
        $key = QuestionAnswerKey::query()->where('question_version_id', $version->getKey())->firstOrFail();
        $value = $key->getAttribute('correct_answer_json');

        return is_array($value) ? $value : [];
    }
}
