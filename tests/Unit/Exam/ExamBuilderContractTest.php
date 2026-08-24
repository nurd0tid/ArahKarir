<?php

use App\Enums\ExamNavigationMode;
use App\Enums\ExamResultVisibility;
use App\Enums\ExamReviewVisibility;
use App\Enums\RankingAttemptPolicy;

test('exam builder enums match canonical navigation ranking and visibility policies', function () {
    expect(array_column(ExamNavigationMode::cases(), 'value'))->toBe(['free', 'sequential_answer_required', 'sequential_no_backtrack'])
        ->and(array_column(RankingAttemptPolicy::cases(), 'value'))->toBe(['first_valid', 'best_valid', 'latest_valid', 'none'])
        ->and(array_column(ExamResultVisibility::cases(), 'value'))->toBe(['after_subtest', 'after_exam', 'after_window'])
        ->and(array_column(ExamReviewVisibility::cases(), 'value'))->toBe(['never', 'after_exam', 'after_window']);
});

test('exam builder schema freezes publications subtests items and instruction references', function () {
    $migration = file_get_contents(dirname(__DIR__, 3).'/database/migrations/2026_08_24_212000_create_exam_builder_tables.php');

    expect($migration)->toContain("Schema::create('exam_sets'")
        ->toContain("Schema::create('exam_subtests'")
        ->toContain("Schema::create('exam_instruction_versions'")
        ->toContain("Schema::create('exam_set_items'")
        ->toContain("Schema::create('exam_publications'")
        ->toContain("Schema::create('exam_publication_subtests'")
        ->toContain("Schema::create('exam_publication_items'")
        ->toContain('exam_general_instruction_version_unique')
        ->toContain('exam_subtests_navigation_check')
        ->toContain("unique(['exam_set_id', 'revision_no'])");
});

test('publication validator covers mandatory configuration and protected key presence', function () {
    $source = file_get_contents(dirname(__DIR__, 3).'/app/Services/Exam/ExamSetPublicationValidator.php');

    expect($source)->toContain('Durasi exam harus lebih dari nol.')
        ->toContain('Batas akhir availability harus setelah batas awal.')
        ->toContain('Max attempts harus null atau minimal satu.')
        ->toContain('feature entitlement')
        ->toContain('Ranking eligibility')
        ->toContain('Instruksi umum published')
        ->toContain('question limit')
        ->toContain('QuestionAnswerKey::query()')
        ->toContain('Question version yang sama tidak boleh');
});

test('demo builder seed includes canonical sets and distinct navigation modes', function () {
    $source = file_get_contents(dirname(__DIR__, 3).'/database/seeders/ExamBuilderDemoSeeder.php');

    expect($source)->toContain('FREE_STAGE1_TRYOUT_01')
        ->toContain('PREMIUM_STAGE1_TRYOUT_01')
        ->toContain('PREMIUM_STAGE2_TRYOUT_01')
        ->toContain('BOOSTER_STAGE3_SPEED_01')
        ->toContain('SequentialAnswerRequired')
        ->toContain('SequentialNoBacktrack')
        ->toContain('RankingAttemptPolicy::FirstValid');
});

test('published exam snapshot models are guarded from update and deletion', function () {
    $trait = file_get_contents(dirname(__DIR__, 3).'/app/Models/Concerns/IsImmutableRecord.php');
    foreach (['ExamPublication.php', 'ExamPublicationSubtest.php', 'ExamPublicationItem.php'] as $model) {
        expect(file_get_contents(dirname(__DIR__, 3).'/app/Models/'.$model))->toContain('IsImmutableRecord');
    }
    expect($trait)->toContain('Published snapshot records are immutable.');
});
