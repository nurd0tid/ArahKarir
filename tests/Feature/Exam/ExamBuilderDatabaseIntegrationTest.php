<?php

use App\Actions\Exam\AttachExamQuestionVersion;
use App\Actions\Exam\CreateExamInstructionVersion;
use App\Actions\Exam\PublishExamInstructionVersion;
use App\Actions\Exam\PublishExamSet;
use App\Actions\Exam\SaveExamSet;
use App\Actions\Exam\SaveExamSubtest;
use App\Data\ExamSetDefinition;
use App\Enums\ExamAccessMode;
use App\Enums\ExamKind;
use App\Enums\ExamNavigationMode;
use App\Enums\ExamResultVisibility;
use App\Enums\ExamReviewVisibility;
use App\Enums\ExamSetStatus;
use App\Enums\RankingAttemptPolicy;
use App\Exceptions\ExamPublicationValidationException;
use App\Models\ExamInstructionVersion;
use App\Models\ExamPublication;
use App\Models\ExamPublicationItem;
use App\Models\ExamSet;
use App\Models\QuestionCategory;
use App\Models\QuestionVersion;
use App\Models\Season;
use App\Models\Stage;
use App\Models\User;
use Database\Seeders\ExamBuilderDemoSeeder;
use Illuminate\Auth\Access\AuthorizationException;

function examBuilderDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (examBuilderDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(ExamBuilderDemoSeeder::class);
    }
});

it('seeds five published exam sets with canonical mapping and policies idempotently', function () {
    $this->seed(ExamBuilderDemoSeeder::class);
    $free = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->firstOrFail();

    expect(ExamSet::query()->count())->toBe(5)
        ->and(ExamPublication::query()->count())->toBe(5)
        ->and($free->status)->toBe(ExamSetStatus::Published)
        ->and($free->max_attempts)->toBe(3)
        ->and($free->ranking_attempt_policy)->toBe(RankingAttemptPolicy::FirstValid)
        ->and($free->subtests()->count())->toBe(4)
        ->and($free->subtests()->get()->map(fn ($subtest): string => $subtest->navigation_mode->value)->all())->toContain('sequential_answer_required', 'sequential_no_backtrack');
})->skip(fn (): bool => ! examBuilderDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('rejects publication until all required builder elements are valid', function () {
    $season = Season::query()->where('is_default', true)->firstOrFail();
    $stage = Stage::query()->whereBelongsTo($season)->firstOrFail();
    $actor = User::query()->where('email', 'admin@career.test')->firstOrFail();
    $exam = ExamSet::query()->create(['season_id' => $season->getKey(), 'stage_id' => $stage->getKey(), 'required_feature_id' => null, 'code' => 'INVALID_EMPTY', 'title' => 'Invalid Empty', 'slug' => 'invalid-empty', 'exam_kind' => ExamKind::Tryout, 'access_mode' => ExamAccessMode::Free, 'status' => ExamSetStatus::Draft, 'duration_seconds' => 600, 'max_attempts' => 3, 'ranking_attempt_policy' => RankingAttemptPolicy::FirstValid, 'result_visibility' => ExamResultVisibility::AfterExam, 'review_visibility' => ExamReviewVisibility::Never, 'ranking_eligible' => true, 'scoring_version' => 'v1', 'created_by' => $actor->getKey()]);

    expect(fn () => app(PublishExamSet::class)->execute($exam, $actor))->toThrow(ExamPublicationValidationException::class, 'Minimal satu subtest');
})->skip(fn (): bool => ! examBuilderDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('requires publish permission before publication validation', function () {
    $staff = User::query()->where('email', 'staff@career.test')->firstOrFail();
    $exam = ExamSet::query()->firstOrFail();

    expect(fn () => app(PublishExamSet::class)->execute($exam, $staff))->toThrow(AuthorizationException::class);
})->skip(fn (): bool => ! examBuilderDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('creates a new frozen publication revision without rewriting the previous snapshot', function () {
    $actor = User::query()->where('email', 'admin@career.test')->firstOrFail();
    $exam = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->firstOrFail();
    $first = $exam->publications()->oldest('revision_no')->firstOrFail();
    $firstTitle = $first->configuration_snapshot['title'];
    $exam->forceFill(['title' => 'Tryout Gratis Tahap 1 Revisi'])->save();
    $second = app(PublishExamSet::class)->execute($exam->fresh(), $actor);

    expect($second->revision_no)->toBe(2)
        ->and($second->configuration_snapshot['title'])->toBe('Tryout Gratis Tahap 1 Revisi')
        ->and($first->fresh()->configuration_snapshot['title'])->toBe($firstTitle)
        ->and(fn () => $first->forceFill(['revision_no' => 9])->save())->toThrow(LogicException::class);
})->skip(fn (): bool => ! examBuilderDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('freezes instruction and item snapshots without serializing protected answer keys', function () {
    $instruction = ExamInstructionVersion::query()->whereNotNull('published_at')->firstOrFail();
    expect(fn () => $instruction->forceFill(['content_html' => 'changed'])->save())->toThrow(LogicException::class);

    $publication = ExamPublication::query()->with('subtests.items')->firstOrFail();
    $payload = json_encode($publication->toArray(), JSON_THROW_ON_ERROR);
    $item = ExamPublicationItem::query()->firstOrFail();
    expect($payload)->not->toContain('correct_answer')->not->toContain('answer_key')
        ->and(fn () => $item->forceFill(['base_order' => 99])->save())->toThrow(LogicException::class);
})->skip(fn (): bool => ! examBuilderDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('builds and publishes a complete exam aggregate only through domain actions', function () {
    $actor = User::query()->where('email', 'admin@career.test')->firstOrFail();
    $season = Season::query()->where('is_default', true)->firstOrFail();
    $stage = Stage::query()->whereBelongsTo($season)->where('code', 'STAGE_3')->firstOrFail();
    $category = QuestionCategory::query()->where('season_id', $season->getKey())->where('code', 'S3_SPEED')->firstOrFail();
    $version = QuestionVersion::query()->whereHas('question', fn ($query) => $query->where('category_id', $category->getKey()))->whereNotNull('published_at')->firstOrFail();
    $definition = new ExamSetDefinition($season, $stage, null, 'ACTION_BUILDER_TEST', 'Action Builder Test', 'action-builder-test', 'Aggregate test', ExamKind::Tryout, ExamAccessMode::Free, 600, null, null, 1, RankingAttemptPolicy::None, ExamResultVisibility::AfterExam, ExamReviewVisibility::Never, false, false, false, 'test-v1');
    $exam = app(SaveExamSet::class)->execute(null, $definition, $actor);
    $subtest = app(SaveExamSubtest::class)->execute($exam, null, $category, 'S3_SPEED', 'Speed Test', 1, 600, ExamNavigationMode::SequentialNoBacktrack, 1, true, $actor);
    app(AttachExamQuestionVersion::class)->execute($subtest, $version, 1, 1, 0, 0, $actor);
    $general = app(CreateExamInstructionVersion::class)->execute($exam, null, '<p>Petunjuk umum action test.</p>', $actor);
    $specific = app(CreateExamInstructionVersion::class)->execute($exam, $subtest, '<p>Petunjuk subtest action test.</p>', $actor);
    app(PublishExamInstructionVersion::class)->execute($general, $actor);
    app(PublishExamInstructionVersion::class)->execute($specific, $actor);
    $publication = app(PublishExamSet::class)->execute($exam->fresh(), $actor);

    expect($publication->revision_no)->toBe(1)
        ->and($publication->subtests()->count())->toBe(1)
        ->and($publication->subtests()->firstOrFail()->items()->count())->toBe(1)
        ->and($exam->fresh()->status)->toBe(ExamSetStatus::Published);
})->skip(fn (): bool => ! examBuilderDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
