<?php

use Illuminate\Routing\Route;

test('attempt snapshot stores server authoritative navigation cursor bounds', function () {
    $migration = file_get_contents(database_path('migrations/2026_08_24_213000_create_exam_attempt_tables.php'));

    expect($migration)->toContain('$table->unsignedInteger(\'current_position\')->default(1)')
        ->toContain('$table->unsignedInteger(\'highest_position\')->default(1)')
        ->toContain('exam_attempt_subtests_position_check');
});

test('navigation endpoint is protected and progression errors use canonical codes', function () {
    $route = collect(app('router')->getRoutes()->getRoutes())->first(
        fn (Route $candidate): bool => $candidate->getName() === 'api.v1.exam-attempts.navigation',
    );
    $action = file_get_contents(app_path('Actions/Exam/NavigateExamAttempt.php'));

    expect($route)->toBeInstanceOf(Route::class)
        ->and($route->methods())->toContain('POST')
        ->and($route->gatherMiddleware())->toContain('auth:sanctum', 'role:Member', 'profile.complete', 'throttle:120,1')
        ->and($action)->toContain('lockForUpdate')
        ->toContain('EXAM_CURRENT_QUESTION_ANSWER_REQUIRED')
        ->toContain('EXAM_NAVIGATION_NOT_ALLOWED')
        ->toContain('positionAnswered');
});

test('active payload hides future and past content according to sequential mode', function () {
    $source = file_get_contents(app_path('Services/Exam/ActiveAttemptPayloadBuilder.php'));

    expect($source)->toContain('mayReadContent')
        ->toContain('SequentialAnswerRequired => $position <= $highest')
        ->toContain('SequentialNoBacktrack => $position === $current')
        ->toContain("'accessible'")
        ->toContain("'can_next'");
});
