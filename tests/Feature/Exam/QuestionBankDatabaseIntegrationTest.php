<?php

use App\Actions\Exam\CommitQuestionImport;
use App\Actions\Exam\StageQuestionImport;
use App\Enums\QuestionImportBatchStatus;
use App\Models\Question;
use App\Models\QuestionAnswerKey;
use App\Models\QuestionAuditEvent;
use App\Models\QuestionCategory;
use App\Models\QuestionImportRow;
use App\Models\QuestionVersion;
use App\Models\User;
use Database\Seeders\QuestionBankDemoSeeder;

function questionBankDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (questionBankDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(QuestionBankDemoSeeder::class);
    }
});

it('seeds the complete taxonomy and an immutable two version fixture idempotently', function () {
    $this->seed(QuestionBankDemoSeeder::class);
    expect(QuestionCategory::query()->count())->toBe(10)
        ->and(Question::query()->count())->toBe(12)
        ->and(QuestionAnswerKey::query()->count())->toBe(13);

    $fixture = Question::query()->whereHas('category', fn ($query) => $query->where('code', 'S1_VERBAL'))->where('question_type', 'single_choice')->firstOrFail();
    expect($fixture->versions()->count())->toBe(2)
        ->and($fixture->versions()->oldest('version_no')->firstOrFail()->locked_at)->not->toBeNull();
})->skip(fn (): bool => ! questionBankDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('refuses mutations to a published version and its protected children', function () {
    $version = QuestionVersion::query()->whereNotNull('published_at')->firstOrFail();
    expect(fn () => $version->forceFill(['stem_html' => 'changed'])->save())->toThrow(LogicException::class);

    $option = $version->options()->firstOrFail();
    expect(fn () => $option->forceFill(['body_html' => 'changed'])->save())->toThrow(LogicException::class);

    $key = QuestionAnswerKey::query()->where('question_version_id', $version->getKey())->firstOrFail();
    expect(fn () => $key->forceFill(['correct_answer_json' => ['option_key' => 'Z']])->save())->toThrow(LogicException::class);
})->skip(fn (): bool => ! questionBankDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('stages invalid imports without creating questions', function () {
    $actor = User::query()->where('email', 'admin@career.test')->firstOrFail();
    $before = Question::query()->count();
    $batch = app(StageQuestionImport::class)->execute($actor, [[
        'season_code' => 'PCPM-40',
        'category_code' => 'UNKNOWN',
        'question_type' => 'single_choice',
        'stem_html' => '',
        'options' => [],
        'correct_option' => 'Z',
    ]]);

    expect($batch->status)->toBe(QuestionImportBatchStatus::Failed)
        ->and($batch->invalid_rows)->toBe(1)
        ->and(Question::query()->count())->toBe($before)
        ->and(QuestionImportRow::query()->firstOrFail()->validation_errors)->not->toBeEmpty();
})->skip(fn (): bool => ! questionBankDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('commits a fully validated staged import and writes safe audit metadata', function () {
    $actor = User::query()->where('email', 'admin@career.test')->firstOrFail();
    $category = QuestionCategory::query()->with('season')->where('code', 'S1_VERBAL')->firstOrFail();
    $batch = app(StageQuestionImport::class)->execute($actor, [[
        'season_code' => $category->season->code,
        'category_code' => 'S1_VERBAL',
        'question_type' => 'short_text_exact',
        'difficulty' => 'easy',
        'stem_html' => '<p>Tulis singkatan bank sentral Indonesia.</p>',
        'accepted_answers' => ['BI'],
    ]]);
    $committed = app(CommitQuestionImport::class)->execute($batch, '01K3M9T7QK0000000000000603');
    $row = $committed->rows()->firstOrFail();
    $audit = $row->question->getAttribute('id') !== null ? $row->question->getKey() : null;
    $event = QuestionAuditEvent::query()->where('question_id', $audit)->firstOrFail();
    $safeMetadata = json_encode($event->safe_metadata, JSON_THROW_ON_ERROR);

    expect($committed->status)->toBe(QuestionImportBatchStatus::Committed)
        ->and($row->question_id)->not->toBeNull()
        ->and(QuestionAnswerKey::query()->whereHas('version', fn ($query) => $query->where('question_id', $audit))->exists())->toBeTrue()
        ->and($safeMetadata)->toContain('short_text_exact')
        ->not->toContain('BI')
        ->not->toContain('accepted_answers');
})->skip(fn (): bool => ! questionBankDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
