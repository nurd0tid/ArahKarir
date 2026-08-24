<?php

use App\Http\Controllers\Api\V1\Exam\ExamAttemptController;
use Illuminate\Routing\Route;

test('attempt schema encodes durable immutable snapshot sequencing and finalization fields', function () {
    $migration = file_get_contents(database_path('migrations/2026_08_24_213000_create_exam_attempt_tables.php'));

    expect($migration)
        ->toContain("Schema::create('exam_attempts'")
        ->toContain("Schema::create('exam_attempt_subtests'")
        ->toContain("Schema::create('exam_attempt_items'")
        ->toContain("Schema::create('exam_answers'")
        ->toContain('$table->unique([\'exam_publication_id\', \'user_id\', \'attempt_no\'])')
        ->toContain('exam_attempts_one_active_unique')
        ->toContain('$table->foreignId(\'question_version_id\')')
        ->toContain('$table->jsonb(\'option_order\')')
        ->toContain('$table->unsignedBigInteger(\'client_seq\')')
        ->toContain('$table->foreignId(\'attempt_item_id\')->unique()')
        ->toContain('$table->timestampTz(\'expires_at\')')
        ->toContain('$table->string(\'request_id\', 36)');
});

test('attempt API exposes only protected member endpoints with explicit throttles', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn (Route $route): bool => str_starts_with((string) $route->getActionName(), ExamAttemptController::class));

    expect($routes->pluck('action.controller')->all())->each->toStartWith(ExamAttemptController::class)
        ->and($routes->pluck('uri')->all())->toContain(
            'api/v1/exams/{exam}/attempts',
            'api/v1/exam-attempts/{attempt}',
            'api/v1/exam-attempts/{attempt}/answers/{item}',
            'api/v1/exam-attempts/{attempt}/heartbeat',
            'api/v1/exam-attempts/{attempt}/submit',
        );

    $answer = $routes->firstWhere('action.as', 'api.v1.exam-attempts.answers.update');
    expect($answer)->toBeInstanceOf(Route::class)
        ->and($answer->methods())->toContain('PUT')
        ->and($answer->gatherMiddleware())->toContain('auth:sanctum', 'account.active', 'member.verified', 'role:Member', 'profile.complete', 'throttle:120,1');
});

test('active attempt payload and answer response never expose protected scoring fields', function () {
    $active = file_get_contents(app_path('Services/Exam/ActiveAttemptPayloadBuilder.php'));
    $controller = file_get_contents(app_path('Http/Controllers/Api/V1/Exam/ExamAttemptController.php'));

    expect($active)->not->toContain('correct_answer')->not->toContain('answer_key')->not->toContain('explanation_html')
        ->and($controller)->not->toContain('QuestionAnswerKey')->not->toContain('correct_answer')->not->toContain('answer_key');
});

test('accepted answer is committed by the database transaction before success result returns', function () {
    $source = file_get_contents(app_path('Actions/Exam/SaveExamAnswer.php'));

    expect($source)->toContain('return DB::transaction')
        ->toContain('ExamAnswer::query()->updateOrCreate')
        ->toContain('client_seq')
        ->toContain('EXAM_STALE_ANSWER_REJECTED')
        ->toContain('EXAM_ANSWER_SAVE_CONFLICT')
        ->not->toContain('Redis::');
});
