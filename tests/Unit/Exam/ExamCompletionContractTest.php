<?php

use Illuminate\Routing\Route;

test('subtest completion schema stores reason duration and protected score snapshots', function () {
    $migration = file_get_contents(database_path('migrations/2026_08_24_213000_create_exam_attempt_tables.php'));

    expect($migration)->toContain('$table->string(\'finalization_reason\', 24)->nullable()')
        ->toContain('$table->unsignedBigInteger(\'duration_ms\')->nullable()')
        ->toContain('$table->decimal(\'final_score\', 12, 3)->nullable()')
        ->toContain('exam_attempt_subtests_reason_check');
});

test('finish and next subtest endpoints are member protected and throttled', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes());

    foreach (['api.v1.exam-attempts.subtests.finish', 'api.v1.exam-attempts.subtests.start'] as $name) {
        $route = $routes->first(fn (Route $candidate): bool => $candidate->getName() === $name);
        expect($route)->toBeInstanceOf(Route::class)
            ->and($route->methods())->toContain('POST')
            ->and($route->gatherMiddleware())->toContain('auth:sanctum', 'role:Member', 'profile.complete', 'throttle:20,1');
    }
});

test('finish is transactional idempotent and distinct from required answer navigation', function () {
    $finish = file_get_contents(app_path('Actions/Exam/FinishExamSubtest.php'));
    $navigate = file_get_contents(app_path('Actions/Exam/NavigateExamAttempt.php'));

    expect($finish)->toContain('DB::transaction')
        ->toContain('lockForUpdate')
        ->toContain('ExamAttemptSubtestStatus::Submitted, ExamAttemptSubtestStatus::AutoSubmitted')
        ->toContain('FinishedEarly')
        ->and($navigate)->toContain('EXAM_CURRENT_QUESTION_ANSWER_REQUIRED');
});

test('completion payload enforces all result visibility modes without answer key fields', function () {
    $source = file_get_contents(app_path('Services/Exam/AttemptCompletionPayloadBuilder.php'));

    expect($source)->toContain('ExamResultVisibility::AfterSubtest')
        ->toContain('ExamResultVisibility::AfterExam')
        ->toContain('ExamResultVisibility::AfterWindow')
        ->toContain('EXAM_RESULT_NOT_AVAILABLE')
        ->not->toContain('answer_key')
        ->not->toContain('correct_answer')
        ->not->toContain('explanation_html');
});
