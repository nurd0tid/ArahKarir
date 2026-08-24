<?php

namespace App\Actions\Exam;

use App\Enums\QuestionType;
use App\Enums\QuestionVersionStatus;
use App\Models\Question;
use App\Models\QuestionAnswerKey;
use App\Models\QuestionAuditEvent;
use App\Models\QuestionVersion;
use App\Services\Exam\QuestionTypeRegistry;
use App\Support\Content\HtmlContentSanitizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final readonly class CreateQuestionVersion
{
    public function __construct(private QuestionTypeRegistry $types, private HtmlContentSanitizer $sanitizer) {}

    /** @param array<string,mixed> $definition */
    public function execute(Question $question, array $definition, ?int $actorId = null, ?string $requestId = null): QuestionVersion
    {
        $type = $question->typeValue();
        $handler = $this->types->for($type);
        $errors = $handler->validateDefinition($definition);
        if ($errors !== []) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }

        return DB::transaction(function () use ($question, $definition, $actorId, $requestId, $type): QuestionVersion {
            $locked = Question::query()->whereKey($question->getKey())->lockForUpdate()->firstOrFail();
            $versionNo = ((int) $locked->versions()->max('version_no')) + 1;
            $version = $locked->versions()->create(['version_no' => $versionNo, 'stem_html' => $this->sanitizer->sanitize((string) ($definition['stem_html'] ?? '')), 'explanation_html' => $this->sanitizer->sanitize((string) ($definition['explanation_html'] ?? '')) ?: null, 'renderer_metadata' => $definition['renderer_metadata'] ?? [], 'status' => QuestionVersionStatus::Draft, 'created_by' => $actorId]);
            foreach (($definition['options'] ?? []) as $i => $option) {
                $version->options()->create(['option_key' => (string) $option['key'], 'body_html' => $this->sanitizer->sanitize((string) $option['body_html']), 'display_order' => $i + 1]);
            }
            QuestionAnswerKey::query()->create(['id' => (string) Str::ulid(), 'question_version_id' => $version->getKey(), 'answer_type' => $type->value, 'correct_answer_json' => $this->answerKey($type, $definition), 'scoring_config' => $definition['scoring_config'] ?? []]);
            QuestionAuditEvent::query()->create(['question_id' => $locked->getKey(), 'question_version_id' => $version->getKey(), 'actor_user_id' => $actorId, 'action' => 'version.created', 'request_id' => $requestId, 'safe_metadata' => ['version_no' => $versionNo, 'question_type' => $type->value], 'created_at' => now()]);

            return $version;
        });
    }

    /**
     * @param  array<string, mixed>  $d
     * @return array<string, mixed>
     */
    private function answerKey(QuestionType $type, array $d): array
    {
        return match ($type) {
            QuestionType::MultipleChoice => ['option_keys' => $d['correct_options']],QuestionType::TriStateStatement => ['value' => $d['correct_value']],QuestionType::NumericInput => ['value' => (float) $d['correct_value'], 'tolerance' => (float) ($d['tolerance'] ?? 0)],QuestionType::ShortTextExact => ['accepted_answers' => $d['accepted_answers']],default => ['option_key' => $d['correct_option']]
        };
    }
}
