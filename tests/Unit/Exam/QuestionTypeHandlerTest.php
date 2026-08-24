<?php

use App\Enums\QuestionType;
use App\Services\Exam\QuestionTypeRegistry;

test('every supported question type owns a renderer', function () {
    $registry = new QuestionTypeRegistry;

    expect(collect(QuestionType::cases())->mapWithKeys(fn (QuestionType $type): array => [$type->value => $registry->for($type)->renderer()])->all())
        ->toBe([
            'single_choice' => 'single-choice',
            'multiple_choice' => 'multiple-choice',
            'tri_state_statement' => 'tri-state-statement',
            'numeric_input' => 'numeric-input',
            'short_text_exact' => 'short-text-exact',
            'passage_single_choice' => 'passage-single-choice',
            'image_single_choice' => 'image-single-choice',
            'speed_item' => 'speed-item',
        ]);
});

test('choice handlers validate definitions normalize answers and score exactly', function () {
    $registry = new QuestionTypeRegistry;
    $single = $registry->for(QuestionType::SingleChoice);
    $definition = [
        'options' => [
            ['key' => 'A', 'body_html' => 'Alpha'],
            ['key' => 'B', 'body_html' => 'Beta'],
        ],
        'correct_option' => 'B',
    ];

    expect($single->validateDefinition($definition))->toBe([])
        ->and($single->validateDefinition([...$definition, 'correct_option' => 'Z']))->not->toBe([])
        ->and($single->normalizeAnswer(' B '))->toBe('B')
        ->and($single->score('B', ['option_key' => 'B']))->toBe(1.0)
        ->and($single->score('A', ['option_key' => 'B']))->toBe(0.0);

    $multiple = $registry->for(QuestionType::MultipleChoice);
    expect($multiple->validateDefinition([...$definition, 'correct_options' => ['A', 'B']]))->toBe([])
        ->and($multiple->normalizeAnswer(['B', 'A', 'B']))->toBe(['A', 'B'])
        ->and($multiple->score(['B', 'A'], ['option_keys' => ['A', 'B']]))->toBe(1.0)
        ->and($multiple->score(['A'], ['option_keys' => ['A', 'B']]))->toBe(0.0);
});

test('structured input handlers reject malformed definitions and apply their scorer', function () {
    $registry = new QuestionTypeRegistry;
    $tri = $registry->for(QuestionType::TriStateStatement);
    $numeric = $registry->for(QuestionType::NumericInput);
    $text = $registry->for(QuestionType::ShortTextExact);

    expect($tri->validateDefinition(['correct_value' => 'indeterminate']))->toBe([])
        ->and($tri->validateDefinition(['correct_value' => 'maybe']))->not->toBe([])
        ->and($tri->score('true', ['value' => 'true']))->toBe(1.0)
        ->and($numeric->validateDefinition(['correct_value' => 12, 'tolerance' => -1]))->not->toBe([])
        ->and($numeric->score('12.04', ['value' => 12, 'tolerance' => 0.05]))->toBe(1.0)
        ->and($numeric->score('12.06', ['value' => 12, 'tolerance' => 0.05]))->toBe(0.0)
        ->and($text->validateDefinition(['accepted_answers' => ['Bank Indonesia', 'BI']]))->toBe([])
        ->and($text->normalizeAnswer('  BANK   Indonesia '))->toBe('bank indonesia')
        ->and($text->score('bi', ['accepted_answers' => ['Bank Indonesia', 'BI']]))->toBe(1.0);
});
