<?php

use App\Actions\Exam\StartExamAttempt;
use App\Actions\Ranking\RebuildExamLeaderboard;
use App\Actions\Ranking\RebuildSeasonLeaderboard;
use App\Enums\ExamAttemptStatus;
use App\Enums\LeaderboardScopeType;
use App\Enums\RankingAttemptPolicy;
use App\Enums\RankingSeasonStatus;
use App\Models\ExamSet;
use App\Models\LeaderboardEntry;
use App\Models\RankingSeason;
use App\Models\RankingSeasonExam;
use App\Models\User;
use App\Services\Ranking\LeaderboardQueryService;
use Database\Seeders\ExamBuilderDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

beforeEach(function () {
    if (filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL)) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(ExamBuilderDemoSeeder::class);
    }
});

it('materializes first best and latest valid attempt policies deterministically', function () {
    $user = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $exam = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->firstOrFail();
    $subtest = $exam->subtests()->firstOrFail();
    $first = app(StartExamAttempt::class)->execute($user, $exam, $subtest)->attempt;
    $first->forceFill(['status' => ExamAttemptStatus::Submitted, 'submitted_at' => now()->subMinute(), 'final_score' => 50, 'normalized_score' => 50, 'duration_ms' => 5000])->save();
    $second = app(StartExamAttempt::class)->execute($user, $exam, $subtest)->attempt;
    $second->forceFill(['status' => ExamAttemptStatus::Submitted, 'submitted_at' => now(), 'final_score' => 90, 'normalized_score' => 90, 'duration_ms' => 4000])->save();
    $publication = $exam->currentPublication()->firstOrFail();

    app(RebuildExamLeaderboard::class)->execute($publication);
    expect(LeaderboardEntry::query()->firstOrFail()->counted_attempt_id)->toBe($first->getKey());

    DB::table('exam_publications')->where('id', $publication->getKey())->update(['ranking_attempt_policy' => RankingAttemptPolicy::BestValid->value]);
    $publication->refresh();
    app(RebuildExamLeaderboard::class)->execute($publication);
    expect(LeaderboardEntry::query()->firstOrFail()->counted_attempt_id)->toBe($second->getKey());

    DB::table('exam_publications')->where('id', $publication->getKey())->update(['ranking_attempt_policy' => RankingAttemptPolicy::LatestValid->value]);
    $publication->refresh();
    app(RebuildExamLeaderboard::class)->execute($publication);
    expect(LeaderboardEntry::query()->firstOrFail()->counted_attempt_id)->toBe($second->getKey());
})->skip(fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL), 'Requires the configured PostgreSQL and Redis test infrastructure.');

it('materializes stable weighted global points and rebuilds Redis hot entries from PostgreSQL', function () {
    $user = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $exam = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->firstOrFail();
    $publication = $exam->currentPublication()->firstOrFail();
    $attempt = app(StartExamAttempt::class)->execute($user, $exam, $exam->subtests()->firstOrFail())->attempt;
    $attempt->forceFill(['status' => ExamAttemptStatus::Submitted, 'submitted_at' => now(), 'final_score' => 80, 'normalized_score' => 80, 'duration_ms' => 5000])->save();
    LeaderboardEntry::query()->create(['scope_type' => LeaderboardScopeType::Exam, 'scope_id' => $publication->getKey(), 'exam_publication_id' => $publication->getKey(), 'user_id' => $user->getKey(), 'counted_attempt_id' => $attempt->getKey(), 'user_public_id_snapshot' => $user->public_id, 'display_name_snapshot' => $user->name, 'display_score' => 80, 'normalized_score' => 80, 'duration_ms' => 5000, 'completed_exams' => 1, 'average_normalized_score' => 80, 'rank_sort_key' => 80, 'reached_at' => now(), 'formula_version' => 'exam_v1', 'generation_id' => (string) str()->ulid()]);
    $rankingSeason = RankingSeason::query()->create(['season_id' => $publication->season_id, 'name' => 'Ranking Test', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'status' => RankingSeasonStatus::Active, 'formula_version' => 'global_v1', 'published' => true]);
    RankingSeasonExam::query()->create(['ranking_season_id' => $rankingSeason->getKey(), 'exam_publication_id' => $publication->getKey(), 'weight' => 1.5, 'configured_min_score' => 0, 'configured_max_score' => 100, 'included_at' => now()]);
    $redis = Mockery::mock();
    $redis->shouldReceive('del')->atLeast()->once();
    $redis->shouldReceive('zadd')->atLeast()->once();
    $redis->shouldReceive('expire')->atLeast()->once();
    Redis::shouldReceive('connection')->with('ranking')->andReturn($redis);

    app(RebuildSeasonLeaderboard::class)->execute($rankingSeason);
    $global = LeaderboardEntry::query()->where('scope_type', LeaderboardScopeType::Season)->firstOrFail();

    expect((float) $global->display_score)->toBe(1200.0)
        ->and((int) $global->completed_exams)->toBe(1);
})->skip(fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL), 'Requires the configured PostgreSQL and Redis test infrastructure.');

it('orders exact ties by stable user public id and keeps own rank outside searched page', function () {
    $users = User::query()->whereIn('email', ['member.complete@career.test', 'member.free@career.test'])->orderBy('public_id')->get();
    $exam = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->firstOrFail();
    $publication = $exam->currentPublication()->firstOrFail();
    foreach ($users as $user) {
        $attempt = app(StartExamAttempt::class)->execute($user, $exam, $exam->subtests()->firstOrFail())->attempt;
        $attempt->forceFill(['status' => ExamAttemptStatus::Submitted, 'submitted_at' => now(), 'final_score' => 80, 'normalized_score' => 80, 'duration_ms' => 5000])->save();
        LeaderboardEntry::query()->create(['scope_type' => LeaderboardScopeType::Exam, 'scope_id' => $publication->getKey(), 'exam_publication_id' => $publication->getKey(), 'user_id' => $user->getKey(), 'counted_attempt_id' => $attempt->getKey(), 'user_public_id_snapshot' => $user->public_id, 'display_name_snapshot' => $user->name, 'display_score' => 80, 'normalized_score' => 80, 'duration_ms' => 5000, 'completed_exams' => 1, 'average_normalized_score' => 80, 'rank_sort_key' => 80, 'reached_at' => now(), 'formula_version' => 'exam_v1', 'generation_id' => (string) str()->ulid()]);
    }

    $page = app(LeaderboardQueryService::class)->page(LeaderboardScopeType::Exam, (int) $publication->getKey(), $users->last(), null, 1, 20);
    expect($page['items'][0]['member_id'])->toBe($users->first()->public_id)
        ->and($page['own']['rank'])->toBe(2);
})->skip(fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL), 'Requires the configured PostgreSQL and Redis test infrastructure.');
