<?php

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\QuestionVersion;
use App\Services\Exam\ActiveQuestionPayloadBuilder;
use App\Support\Content\HtmlContentSanitizer;
use Illuminate\Database\Eloquent\Collection;

test('active question payload exposes renderer inputs but never answer or explanation', function () {
    $question = new Question(['question_type' => QuestionType::SingleChoice]);
    $version = new QuestionVersion([
        'stem_html' => '<p onclick="bad()">Pilih jawaban.</p><script>bad()</script>',
        'explanation_html' => '<p>Rahasia penjelasan.</p>',
        'renderer_metadata' => ['layout' => 'stacked'],
    ]);
    $version->public_id = '01K3M9T7QK0000000000000601';
    $option = new QuestionOption(['option_key' => 'A', 'body_html' => '<strong>Aman</strong>']);
    $option->public_id = '01K3M9T7QK0000000000000602';
    $version->setRelation('question', $question);
    $version->setRelation('options', new Collection([$option]));

    $payload = (new ActiveQuestionPayloadBuilder(new HtmlContentSanitizer))->build($version);
    $json = json_encode($payload, JSON_THROW_ON_ERROR);

    expect($payload['type'])->toBe('single_choice')
        ->and($payload['options'][0]['key'])->toBe('A')
        ->and($json)->not->toContain('correct')
        ->not->toContain('Rahasia penjelasan')
        ->not->toContain('onclick')
        ->not->toContain('<script');
});
