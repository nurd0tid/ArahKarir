<?php

use Illuminate\Routing\Route;

test('question report schema pins exact immutable context and audited lifecycle', function () {
    $migration = file_get_contents(database_path('migrations/2026_08_24_214000_create_question_report_tables.php'));
    expect($migration)->toContain("Schema::create('question_reports'")
        ->toContain('$table->foreignId(\'exam_attempt_item_id\')')
        ->toContain('$table->foreignId(\'question_version_id\')')
        ->toContain('$table->foreignId(\'replacement_question_version_id\')')
        ->toContain('question_reports_one_open_per_item')
        ->toContain('question_reports_reason_length_check')
        ->toContain("Schema::create('question_report_events'")
        ->toContain("Schema::create('exam_regrade_runs'");
});

test('member report endpoint is profile protected rate limited and canonical', function () {
    $route = collect(app('router')->getRoutes()->getRoutes())->first(fn (Route $candidate): bool => $candidate->getName() === 'api.v1.exam-attempts.question-reports.store');
    expect($route)->toBeInstanceOf(Route::class)
        ->and($route->methods())->toContain('POST')
        ->and($route->gatherMiddleware())->toContain('auth:sanctum', 'role:Member', 'profile.complete', 'throttle:question-report');

    $source = file_get_contents(app_path('Actions/Exam/CreateQuestionReport.php'));
    expect($source)->toContain('where(\'public_id\', $questionToken)')
        ->toContain('where(\'exam_attempt_id\', $locked->getKey())')
        ->toContain('\'question_version_id\' => $item->question_version_id')
        ->toContain('reported_remaining_seconds')
        ->not->toContain('QuestionAnswerKey');
});

test('resolution always creates a new version and regrade records score before and after', function () {
    $resolve = file_get_contents(app_path('Actions/Exam/ResolveQuestionReportWithVersion.php'));
    $regrade = file_get_contents(app_path('Actions/Exam/RegradeExamAttempt.php'));
    expect($resolve)->toContain('$this->versions->execute')
        ->toContain('\'replacement_question_version_id\' => $replacement->getKey()')
        ->and($regrade)->toContain('$actor->can(\'exam_results.regrade\')')
        ->toContain('\'old_score\' => $oldScore')
        ->toContain('\'new_score\' => $score')
        ->toContain("'event_type' => 'attempt.regraded'");
});

test('answer key panel and route use separate granular permissions', function () {
    $controller = file_get_contents(app_path('Http/Controllers/Admin/QuestionReportController.php'));
    $routes = file_get_contents(base_path('routes/web.php'));
    expect($controller)->toContain('$user->can(\'questions.answer_key.read\')')
        ->and($routes)->toContain("middleware('can:question_reports.read')")
        ->toContain("middleware('can:exam_results.regrade')");
});
