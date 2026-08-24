<?php

namespace App\Services\Exam;

use App\Models\QuestionOption;
use App\Models\QuestionVersion;
use App\Support\Content\HtmlContentSanitizer;

final readonly class ActiveQuestionPayloadBuilder
{
    public function __construct(private HtmlContentSanitizer $sanitizer) {}

    /** @return array<string,mixed> */
    public function build(QuestionVersion $version): array
    {
        $version->loadMissing(['question', 'options']);
        $type = $version->question->typeValue();

        return ['id' => $version->public_id, 'type' => $type->value, 'stem_html' => $this->sanitizer->sanitize((string) $version->stem_html), 'renderer_metadata' => $version->renderer_metadata ?? [], 'options' => $version->options->map(fn (QuestionOption $option): array => ['id' => $option->public_id, 'key' => $option->option_key, 'body_html' => $this->sanitizer->sanitize((string) $option->body_html)])->all()];
    }
}
