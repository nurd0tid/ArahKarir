<?php

use App\Models\QuestionVersion;

test('question bank migration separates answer keys and import staging', function () {
    $migration = file_get_contents(dirname(__DIR__, 3).'/database/migrations/2026_08_24_211000_create_question_bank_tables.php');

    expect($migration)
        ->toContain("Schema::create('question_categories'")
        ->toContain("Schema::create('questions'")
        ->toContain("Schema::create('question_versions'")
        ->toContain("Schema::create('question_answer_keys'")
        ->toContain("Schema::create('question_import_batches'")
        ->toContain("Schema::create('question_import_rows'")
        ->toContain("unique(['question_id', 'version_no'])")
        ->toContain("foreignId('question_version_id')->unique()")
        ->toContain('questions_type_check');
});

test('generic question version model has no answer key relation', function () {
    expect(method_exists(QuestionVersion::class, 'answerKey'))->toBeFalse()
        ->and(method_exists(QuestionVersion::class, 'answerKeys'))->toBeFalse();
});

test('published child records contain immutable guards', function () {
    $root = dirname(__DIR__, 3).'/app/Models/';
    expect(file_get_contents($root.'QuestionVersion.php'))->toContain('Published or used question versions are immutable')
        ->and(file_get_contents($root.'QuestionOption.php'))->toContain('Options on published or used question versions are immutable')
        ->and(file_get_contents($root.'QuestionAnswerKey.php'))->toContain('Answer keys on published or used question versions are immutable');
});

test('demo seed covers the canonical three stage taxonomy with synthetic fixtures', function () {
    $seed = file_get_contents(dirname(__DIR__, 3).'/database/seeders/QuestionBankDemoSeeder.php');
    foreach (['S1_VERBAL', 'S1_NUMERICAL', 'S1_DIGIT_SYMBOL', 'S1_DIAGRAMMATICAL', 'S2_TPU', 'S2_TPK', 'S2_TBI_STRUCTURE', 'S2_TBI_WRITTEN', 'S2_TBI_READING', 'S3_SPEED'] as $code) {
        expect($seed)->toContain($code);
    }

    expect($seed)->toContain('revision_fixture')->toContain("'locked_at'");
});
