<?php

use App\Actions\Exam\FinalizeExamAttempt;
use App\Actions\Exam\FinishExamSubtest;
use App\Actions\Exam\NavigateExamAttempt;
use App\Actions\Exam\SaveExamAnswer;
use App\Actions\Exam\StartExamAttempt;
use App\Actions\Exam\StartNextExamSubtest;
use App\Enums\ExamAttemptStatus;
use App\Enums\ExamFinalizationReason;
use App\Enums\ExamResultVisibility;
use App\Exceptions\ExamAttemptException;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamSet;
use App\Models\ExamSubtest;
use App\Models\QuestionOption;
use App\Models\User;
use App\Services\Exam\ActiveAttemptPayloadBuilder;
use App\Services\Exam\AttemptCompletionPayloadBuilder;
use Database\Seeders\ExamBuilderDemoSeeder;
use Illuminate\Support\Facades\Redis;
use Laravel\Sanctum\Sanctum;

function examAttemptDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

/** @return array{User, ExamSet, ExamSubtest} */
function seededAttemptContext(): array
{
    $user = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $exam = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->firstOrFail();
    $subtest = $exam->subtests()->where('code', 'S1_VERBAL')->firstOrFail();

    return [$user, $exam, $subtest];
}

beforeEach(function () {
    if (examAttemptDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        config()->set('commerce.entitlement_cache_store', 'array');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(ExamBuilderDemoSeeder::class);
    }
});

it('creates one immutable publication snapshot and resumes duplicate start', function () {
    [$user, $exam, $subtest] = seededAttemptContext();
    $start = app(StartExamAttempt::class);
    $first = $start->execute($user, $exam, $subtest, '01K3M9T7QK0000000000001001');
    $second = $start->execute($user, $exam, $subtest, '01K3M9T7QK0000000000001002');

    expect($first->resumed)->toBeFalse()
        ->and($second->resumed)->toBeTrue()
        ->and($second->attempt->is($first->attempt))->toBeTrue()
        ->and($first->attempt->subtests)->toHaveCount(4)
        ->and($first->attempt->items)->toHaveCount(6)
        ->and($first->attempt->expires_at->greaterThan($first->attempt->started_at))->toBeTrue();

    $payload = json_encode(app(ActiveAttemptPayloadBuilder::class)->build($first->attempt), JSON_THROW_ON_ERROR);
    expect($payload)->not->toContain('correct_answer')->not->toContain('answer_key')->not->toContain('explanation_html');
})->skip(fn (): bool => ! examAttemptDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('durably saves idempotent answer and rejects stale or conflicting client sequence', function () {
    [$user, $exam, $subtest] = seededAttemptContext();
    $attempt = app(StartExamAttempt::class)->execute($user, $exam, $subtest)->attempt;
    $item = $attempt->items()->whereHas('subtest', fn ($query) => $query->where('status', 'active'))->firstOrFail();
    $option = QuestionOption::query()->where('question_version_id', $item->question_version_id)->firstOrFail();
    $other = QuestionOption::query()->where('question_version_id', $item->question_version_id)->whereKeyNot($option->getKey())->firstOrFail();
    $save = app(SaveExamAnswer::class);

    $created = $save->execute($user, $attempt, $item, $option->public_id, 4);
    $repeat = $save->execute($user, $attempt, $item, $option->public_id, 4);

    expect($created->idempotent)->toBeFalse()
        ->and($repeat->idempotent)->toBeTrue()
        ->and($repeat->answer)->toBe($option->public_id)
        ->and(ExamAnswer::query()->where('attempt_item_id', $item->getKey())->count())->toBe(1)
        ->and((int) ExamAnswer::query()->where('attempt_item_id', $item->getKey())->value('client_seq'))->toBe(4);

    expect(fn () => $save->execute($user, $attempt, $item, $other->public_id, 3))
        ->toThrow(ExamAttemptException::class, 'Jawaban lama ditolak.');
    expect(fn () => $save->execute($user, $attempt, $item, $other->public_id, 4))
        ->toThrow(ExamAttemptException::class, 'Urutan yang sama membawa jawaban berbeda.');
})->skip(fn (): bool => ! examAttemptDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('finalizes idempotently and computes score from protected server key', function () {
    [$user, $exam, $subtest] = seededAttemptContext();
    $attempt = app(StartExamAttempt::class)->execute($user, $exam, $subtest)->attempt;
    $attempt->forceFill(['started_at' => now()->subSeconds(5)->setMicrosecond(321000)])->save();
    $item = $attempt->items()->whereHas('subtest', fn ($query) => $query->where('status', 'active'))->firstOrFail();
    $option = QuestionOption::query()->where('question_version_id', $item->question_version_id)->firstOrFail();
    app(SaveExamAnswer::class)->execute($user, $attempt, $item, $option->public_id, 1);

    $first = app(FinalizeExamAttempt::class)->execute($user, $attempt, ExamFinalizationReason::Submitted);
    $second = app(FinalizeExamAttempt::class)->execute($user, $attempt, ExamFinalizationReason::Submitted);

    expect($first->idempotent)->toBeFalse()
        ->and($second->idempotent)->toBeTrue()
        ->and($second->attempt->status)->toBe(ExamAttemptStatus::Submitted)
        ->and($second->attempt->submitted_at)->not->toBeNull()
        ->and($second->attempt->duration_ms)->toBeInt()->toBeGreaterThan(0)
        ->and((int) $second->attempt->correct_count + (int) $second->attempt->wrong_count + (int) $second->attempt->unanswered_count)->toBe(6);
})->skip(fn (): bool => ! examAttemptDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('keeps accepted answers durable when Redis is unavailable', function () {
    [$user, $exam, $subtest] = seededAttemptContext();
    Redis::shouldReceive('connection')->never();
    $attempt = app(StartExamAttempt::class)->execute($user, $exam, $subtest)->attempt;
    $item = $attempt->items()->whereHas('subtest', fn ($query) => $query->where('status', 'active'))->firstOrFail();
    $option = QuestionOption::query()->where('question_version_id', $item->question_version_id)->firstOrFail();

    app(SaveExamAnswer::class)->execute($user, $attempt, $item, $option->public_id, 1);

    expect(ExamAnswer::query()->where('attempt_item_id', $item->getKey())->exists())->toBeTrue();
})->skip(fn (): bool => ! examAttemptDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('serves API envelope request id refresh and auto-finalizes expiry', function () {
    [$user, $exam, $subtest] = seededAttemptContext();
    Sanctum::actingAs($user);
    $requestId = '01K3M9T7QK0000000000001101';

    $started = $this->withHeader('X-Request-ID', $requestId)->postJson(route('api.v1.exams.attempts.start', $exam), ['subtest_id' => $subtest->public_id])
        ->assertCreated()->assertHeader('X-Request-ID', $requestId)
        ->assertJsonPath('code', 'EXAM_ATTEMPT_STARTED')->assertJsonPath('meta.request_id', $requestId)
        ->assertJsonMissing(['correct_answer'])->assertJsonMissing(['answer_key']);
    $attempt = ExamAttempt::query()->where('public_id', $started->json('data.attempt_id'))->firstOrFail();

    $this->getJson(route('api.v1.exam-attempts.show', $attempt))->assertOk()->assertJsonPath('code', 'EXAM_ATTEMPT_LOADED');
    $this->travel(11)->minutes();
    $this->postJson(route('api.v1.exam-attempts.heartbeat', $attempt))->assertGone()->assertJsonPath('code', 'EXAM_ATTEMPT_EXPIRED');
    expect($attempt->fresh()->status)->toBe(ExamAttemptStatus::AutoSubmitted);
})->skip(fn (): bool => ! examAttemptDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('rejects unauthenticated forbidden ownership invalid answer and excess attempts through API', function () {
    [$user, $exam, $subtest] = seededAttemptContext();
    $this->postJson(route('api.v1.exams.attempts.start', $exam), ['subtest_id' => $subtest->public_id])->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');

    Sanctum::actingAs($user);
    $started = $this->postJson(route('api.v1.exams.attempts.start', $exam), ['subtest_id' => $subtest->public_id])->assertCreated();
    $attempt = ExamAttempt::query()->where('public_id', $started->json('data.attempt_id'))->firstOrFail();
    $item = $attempt->items()->whereHas('subtest', fn ($query) => $query->where('status', 'active'))->firstOrFail();
    $this->putJson(route('api.v1.exam-attempts.answers.update', [$attempt, $item]), ['client_seq' => 1])
        ->assertUnprocessable()->assertJsonPath('code', 'EXAM_ANSWER_INVALID');

    $other = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    Sanctum::actingAs($other);
    $this->getJson(route('api.v1.exam-attempts.show', $attempt))->assertNotFound()->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
})->skip(fn (): bool => ! examAttemptDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('blocks sequential progression until the current answer is durably saved', function () {
    [$user, $exam, $subtest] = seededAttemptContext();
    $attempt = app(StartExamAttempt::class)->execute($user, $exam, $subtest)->attempt;
    $items = $attempt->subtests()->where('status', 'active')->firstOrFail()->items()->get();
    $current = $items->firstOrFail();
    $next = $items->skip(1)->firstOrFail();

    try {
        app(NavigateExamAttempt::class)->execute($user, $attempt, $next);
        $this->fail('Progression without a durable answer should be rejected.');
    } catch (ExamAttemptException $exception) {
        expect($exception->errorCode)->toBe('EXAM_CURRENT_QUESTION_ANSWER_REQUIRED')->and($exception->httpStatus)->toBe(409);
    }

    $option = QuestionOption::query()->where('question_version_id', $current->question_version_id)->firstOrFail();
    app(SaveExamAnswer::class)->execute($user, $attempt, $current, $option->public_id, 1);
    $moved = app(NavigateExamAttempt::class)->execute($user, $attempt, $next);
    $payload = app(ActiveAttemptPayloadBuilder::class)->build($moved);

    expect($payload['subtest']['current_position'])->toBe(2)
        ->and($payload['items'])->toHaveCount(2)
        ->and($payload['navigator'][1]['accessible'])->toBeTrue();
})->skip(fn (): bool => ! examAttemptDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('enforces no backtrack and never returns prior question content after progression', function () {
    [$user, $exam] = seededAttemptContext();
    $subtest = $exam->subtests()->where('code', 'S1_NUMERICAL')->firstOrFail();
    $attempt = app(StartExamAttempt::class)->execute($user, $exam, $subtest)->attempt;
    $items = $attempt->subtests()->where('status', 'active')->firstOrFail()->items()->get();
    $current = $items->firstOrFail();
    $next = $items->skip(1)->firstOrFail();

    app(SaveExamAnswer::class)->execute($user, $attempt, $current, 10, 1);
    $moved = app(NavigateExamAttempt::class)->execute($user, $attempt, $next);
    $payload = app(ActiveAttemptPayloadBuilder::class)->build($moved);

    expect($payload['items'])->toHaveCount(1)
        ->and($payload['items'][0]['position'])->toBe(2)
        ->and($payload['subtest']['can_previous'])->toBeFalse();

    try {
        app(NavigateExamAttempt::class)->execute($user, $attempt, $current);
        $this->fail('No-backtrack navigation should reject prior content.');
    } catch (ExamAttemptException $exception) {
        expect($exception->errorCode)->toBe('EXAM_NAVIGATION_NOT_ALLOWED')->and($exception->httpStatus)->toBe(409);
    }
})->skip(fn (): bool => ! examAttemptDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('rejects direct API progression bypass then accepts it after answer acknowledgement', function () {
    [$user, $exam, $subtest] = seededAttemptContext();
    Sanctum::actingAs($user);
    $started = $this->postJson(route('api.v1.exams.attempts.start', $exam), ['subtest_id' => $subtest->public_id])->assertCreated();
    $attempt = ExamAttempt::query()->where('public_id', $started->json('data.attempt_id'))->firstOrFail();
    $items = $attempt->subtests()->where('status', 'active')->firstOrFail()->items()->get();
    $current = $items->firstOrFail();
    $next = $items->skip(1)->firstOrFail();

    $this->postJson(route('api.v1.exam-attempts.navigation', $attempt), ['target_item_id' => $next->public_id])
        ->assertConflict()->assertJsonPath('code', 'EXAM_CURRENT_QUESTION_ANSWER_REQUIRED');
    $option = QuestionOption::query()->where('question_version_id', $current->question_version_id)->firstOrFail();
    $this->putJson(route('api.v1.exam-attempts.answers.update', [$attempt, $current]), ['answer' => $option->public_id, 'client_seq' => 1])
        ->assertOk()->assertJsonPath('code', 'EXAM_ANSWER_SAVED');
    $this->postJson(route('api.v1.exam-attempts.navigation', $attempt), ['target_item_id' => $next->public_id])
        ->assertOk()->assertJsonPath('code', 'EXAM_NAVIGATION_UPDATED')->assertJsonPath('data.subtest.current_position', 2);
})->skip(fn (): bool => ! examAttemptDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('explicitly finishes with unanswered questions idempotently while next remains answer guarded', function () {
    [$user, $exam, $subtest] = seededAttemptContext();
    $attempt = app(StartExamAttempt::class)->execute($user, $exam, $subtest)->attempt;
    $active = $attempt->subtests()->where('status', 'active')->firstOrFail();
    $active->forceFill(['started_at' => now()->subSeconds(3)->setMicrosecond(654000)])->save();
    $nextItem = $active->items()->orderBy('display_order')->skip(1)->firstOrFail();

    try {
        app(NavigateExamAttempt::class)->execute($user, $attempt, $nextItem);
        $this->fail('Progression without a durable answer should be rejected.');
    } catch (ExamAttemptException $exception) {
        expect($exception->errorCode)->toBe('EXAM_CURRENT_QUESTION_ANSWER_REQUIRED')->and($exception->httpStatus)->toBe(409);
    }

    $first = app(FinishExamSubtest::class)->execute($user, $attempt, $active);
    $second = app(FinishExamSubtest::class)->execute($user, $attempt, $active);

    expect($first->idempotent)->toBeFalse()
        ->and($second->idempotent)->toBeTrue()
        ->and($first->subtest->finalization_reason)->toBe(ExamFinalizationReason::FinishedEarly->value)
        ->and($first->subtest->duration_ms)->toBeInt()->toBeGreaterThan(0)
        ->and((int) $first->subtest->unanswered_count)->toBe((int) $first->subtest->question_count)
        ->and($first->attempt->status)->toBe(ExamAttemptStatus::Active);
})->skip(fn (): bool => ! examAttemptDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('starts only the next pending subtest and returns active content', function () {
    [$user, $exam, $subtest] = seededAttemptContext();
    $attempt = app(StartExamAttempt::class)->execute($user, $exam, $subtest)->attempt;
    $active = $attempt->subtests()->where('status', 'active')->firstOrFail();
    app(FinishExamSubtest::class)->execute($user, $attempt, $active);
    $next = $attempt->subtests()->where('status', 'pending')->orderBy('display_order')->firstOrFail();

    $started = app(StartNextExamSubtest::class)->execute($user, $attempt, $next);
    $payload = app(ActiveAttemptPayloadBuilder::class)->build($started);

    expect($payload['mode'])->toBe('active')
        ->and($payload['subtest']['id'])->toBe($next->public_id);
})->skip(fn (): bool => ! examAttemptDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('shows per subtest results only when snapshot visibility permits it', function () {
    [$user, $exam, $subtest] = seededAttemptContext();
    $attempt = app(StartExamAttempt::class)->execute($user, $exam, $subtest)->attempt;
    $attempt->forceFill(['result_visibility_snapshot' => ExamResultVisibility::AfterSubtest->value])->save();
    $active = $attempt->subtests()->where('status', 'active')->firstOrFail();
    app(FinishExamSubtest::class)->execute($user, $attempt, $active);

    $payload = app(AttemptCompletionPayloadBuilder::class)->build($attempt->fresh());
    expect($payload['result'])->toBeNull()
        ->and($payload['subtests'][0]['result'])->toBeArray()
        ->and(json_encode($payload, JSON_THROW_ON_ERROR))->not->toContain('answer_key')->not->toContain('correct_answer');
})->skip(fn (): bool => ! examAttemptDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
