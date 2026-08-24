<?php

use App\Actions\Exam\StartExamAttempt;
use App\Enums\ExamAttemptStatus;
use App\Enums\ExamKind;
use App\Enums\RankingSeasonStatus;
use App\Models\ExamSet;
use App\Models\RankingSeason;
use App\Models\User;
use App\Services\Performance\MemberPerformanceAnalyticsService;
use Database\Seeders\ExamBuilderDemoSeeder;

beforeEach(function () {
    if (filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL)) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(ExamBuilderDemoSeeder::class);
    }
});

it('filters finalized analytics by member season stage and exam kind', function () {
    $user = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $exam = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->firstOrFail();
    $attempt = app(StartExamAttempt::class)->execute($user, $exam, $exam->subtests()->firstOrFail())->attempt;
    $attempt->forceFill(['status' => ExamAttemptStatus::Submitted, 'submitted_at' => now(), 'normalized_score' => 84, 'duration_ms' => 600000])->save();
    $rankingSeason = RankingSeason::query()->create(['season_id' => $exam->season_id, 'name' => 'Ranking Analytics', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'status' => RankingSeasonStatus::Active, 'formula_version' => 'global_v1', 'published' => true]);

    $result = app(MemberPerformanceAnalyticsService::class)->forMember($user, $rankingSeason, $exam->stage, ExamKind::Tryout);

    expect($result['empty'])->toBeFalse()
        ->and($result['summary']['completed_attempts'])->toBe(1)
        ->and($result['summary']['average_score'])->toBe(84.0)
        ->and($result['summary']['average_duration_seconds'])->toBe(600);
})->skip(fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL), 'Requires the configured PostgreSQL test database.');
