<?php

use App\Enums\ExamAttemptStatus;
use App\Enums\MemberStageProgressStatus;
use App\Models\ExamAttempt;
use App\Models\ExamSet;
use App\Models\LearningResource;
use App\Models\MemberStageProgression;
use App\Models\Stage;
use App\Models\User;
use App\Services\Learning\LearningCatalogPresenter;
use App\Services\Learning\MemberStageProgressionService;
use Database\Seeders\DemoScenarioSeeder;
use Illuminate\Support\Facades\Schema;

function stageProgressionDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (stageProgressionDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        config()->set('commerce.entitlement_cache_store', 'array');
        $this->artisan('migrate:fresh')->assertSuccessful();
        $this->seed(DemoScenarioSeeder::class);
    }
});

it('migrates the durable progression ledger with its unique contract', function () {
    expect(Schema::hasTable('member_stage_progressions'))->toBeTrue()
        ->and(Schema::hasColumns('member_stage_progressions', ['user_id', 'season_id', 'stage_id', 'status', 'best_score', 'qualifying_attempts', 'completed_at']))->toBeTrue();
})->skip(fn (): bool => ! stageProgressionDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('seeds current completed and graduated member journeys idempotently', function () {
    $this->seed(DemoScenarioSeeder::class);
    $stage2 = User::query()->where('email', 'member.stage2@career.test')->firstOrFail();
    $graduate = User::query()->where('email', 'member.complete@career.test')->firstOrFail();

    expect($stage2->memberStageProgressions()->where('status', MemberStageProgressStatus::Completed)->count())->toBe(1)
        ->and($stage2->memberStageProgressions()->where('status', MemberStageProgressStatus::Current)->count())->toBe(1)
        ->and($graduate->memberStageProgressions()->where('status', MemberStageProgressStatus::Completed)->count())->toBe(3);

    $this->actingAs($stage2)->get(route('member.learning.index'))->assertOk()->assertSee('Fokus saat ini');
    $this->actingAs($graduate)->get(route('member.learning.index'))->assertOk()->assertSee('Program selesai')->assertSee('seluruh tahap telah kamu tuntaskan');
})->skip(fn (): bool => ! stageProgressionDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('advances a passing premium attempt idempotently without granting stage two entitlement', function () {
    $user = User::query()->where('email', 'member.stage1@career.test')->firstOrFail();
    $stage2Exam = ExamSet::query()->where('code', 'PREMIUM_STAGE2_TRYOUT_01')->with(['currentPublication', 'stage'])->firstOrFail();
    $stage2Publication = $stage2Exam->currentPublication;
    $stage2StartedAt = now()->subHours(3);
    $outOfOrderAttempt = ExamAttempt::query()->create([
        'exam_set_id' => $stage2Exam->getKey(), 'exam_publication_id' => $stage2Publication->getKey(), 'user_id' => $user->getKey(), 'attempt_no' => 6,
        'status' => ExamAttemptStatus::Submitted, 'started_at' => $stage2StartedAt, 'expires_at' => $stage2StartedAt->copy()->addHours(2), 'submitted_at' => $stage2StartedAt->copy()->addHour(),
        'final_score' => 90, 'max_score' => 100, 'normalized_score' => 90, 'correct_count' => 9, 'wrong_count' => 1, 'unanswered_count' => 0,
        'duration_ms' => 3600000, 'scoring_version' => $stage2Publication->scoring_version, 'ranking_attempt_policy' => $stage2Publication->ranking_attempt_policy,
        'ranking_eligible_snapshot' => false, 'result_visibility_snapshot' => $stage2Publication->result_visibility, 'review_visibility_snapshot' => $stage2Publication->review_visibility,
        'general_instruction_version_id' => $stage2Publication->general_instruction_version_id,
    ]);
    $service = app(MemberStageProgressionService::class);
    $service->recordFinalizedAttempt($user, $outOfOrderAttempt);
    expect(MemberStageProgression::query()->whereBelongsTo($user)->where('stage_id', $stage2Exam->stage_id)->exists())->toBeFalse();

    $exam = ExamSet::query()->where('code', 'PREMIUM_STAGE1_TRYOUT_01')->with(['currentPublication', 'stage'])->firstOrFail();
    $publication = $exam->currentPublication;
    $startedAt = now()->subHour();
    $attempt = ExamAttempt::query()->create([
        'exam_set_id' => $exam->getKey(), 'exam_publication_id' => $publication->getKey(), 'user_id' => $user->getKey(), 'attempt_no' => 7,
        'status' => ExamAttemptStatus::Submitted, 'started_at' => $startedAt, 'expires_at' => $startedAt->copy()->addHours(2), 'submitted_at' => now(),
        'final_score' => 82, 'max_score' => 100, 'normalized_score' => 82, 'correct_count' => 8, 'wrong_count' => 2, 'unanswered_count' => 0,
        'duration_ms' => 3600000, 'scoring_version' => $publication->scoring_version, 'ranking_attempt_policy' => $publication->ranking_attempt_policy,
        'ranking_eligible_snapshot' => false, 'result_visibility_snapshot' => $publication->result_visibility, 'review_visibility_snapshot' => $publication->review_visibility,
        'general_instruction_version_id' => $publication->general_instruction_version_id,
    ]);

    $service->recordFinalizedAttempt($user, $attempt);
    $service->recordFinalizedAttempt($user, $attempt);

    $stage1 = Stage::query()->where('code', 'STAGE_1')->firstOrFail();
    $stage2 = Stage::query()->where('code', 'STAGE_2')->firstOrFail();
    expect(MemberStageProgression::query()->whereBelongsTo($user)->whereBelongsTo($stage1)->value('status'))->toBe(MemberStageProgressStatus::Completed)
        ->and(MemberStageProgression::query()->whereBelongsTo($user)->whereBelongsTo($stage2)->value('status'))->toBe(MemberStageProgressStatus::Current)
        ->and(MemberStageProgression::query()->whereBelongsTo($user)->whereBelongsTo($stage1)->value('qualifying_attempts'))->toBe(1);

    $locked = LearningResource::query()->whereBelongsTo($stage2)->where('resource_type', 'booster')->firstOrFail();
    expect(app(LearningCatalogPresenter::class)->allowed($user, $locked))->toBeFalse();
    $this->actingAs($user)->get(route('member.learning.index'))->assertOk()->assertSee('Fokus saat ini')->assertSee('Tahap selesai');
})->skip(fn (): bool => ! stageProgressionDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
