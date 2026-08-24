<?php

use Illuminate\Routing\Route;

test('durable leaderboard schema supports exam season formulas and deterministic tie data', function () {
    $migration = file_get_contents(database_path('migrations/2026_08_24_216000_create_leaderboard_tables.php'));

    expect($migration)->toContain("Schema::create('ranking_seasons'")
        ->toContain("Schema::create('ranking_season_exams'")
        ->toContain("Schema::create('leaderboard_entries'")
        ->toContain('$table->unique([\'scope_type\', \'scope_id\', \'user_id\'])')
        ->toContain('formula_version')
        ->toContain('duration_ms')
        ->toContain('reached_at')
        ->toContain('user_public_id_snapshot')
        ->toContain('leaderboard_entries_scope_check');
});

test('exam materializer supports all attempt policies and durable eligibility rules', function () {
    $source = file_get_contents(app_path('Actions/Ranking/RebuildExamLeaderboard.php'));

    expect($source)->toContain('RankingAttemptPolicy::FirstValid')
        ->toContain('RankingAttemptPolicy::BestValid')
        ->toContain('RankingAttemptPolicy::LatestValid')
        ->toContain('RankingAttemptPolicy::None')
        ->toContain("whereNull('invalidated_at')")
        ->toContain("where('ranking_eligible_snapshot', true)")
        ->toContain("whereNull('ranking_excluded_at')")
        ->toContain('generation_id');
});

test('database ordering encodes every deterministic exam and season tie break', function () {
    $source = file_get_contents(app_path('Services/Ranking/LeaderboardQueryService.php'));

    expect($source)->toContain('display_score DESC, duration_ms ASC, reached_at ASC, user_public_id_snapshot ASC')
        ->toContain('completed_exams DESC, average_normalized_score DESC')
        ->toContain('ROW_NUMBER() OVER')
        ->toContain("'source' => 'postgresql'");
});

test('hot cache is namespaced rebuildable and never authoritative', function () {
    $source = file_get_contents(app_path('Services/Ranking/LeaderboardHotStore.php'));

    expect($source)->toContain("'app:v1:leaderboard:'")
        ->toContain('$redis->del($key)')
        ->toContain('$redis->zadd')
        ->toContain('leaderboard.redis_rebuild_failed')
        ->toContain('return false');
});

test('rankings expose authenticated throttled API and private broadcast channels', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes());
    foreach (['api.v1.rankings.exams.index', 'api.v1.rankings.exams.me', 'api.v1.rankings.global.index', 'api.v1.rankings.global.me'] as $name) {
        $route = $routes->first(fn (Route $candidate): bool => $candidate->getName() === $name);
        expect($route)->toBeInstanceOf(Route::class)
            ->and($route->gatherMiddleware())->toContain('auth:sanctum', 'role:Member', 'throttle:60,1');
    }

    $event = file_get_contents(app_path('Events/LeaderboardUpdated.php'));
    $channels = file_get_contents(base_path('routes/channels.php'));
    expect($event)->toContain('ShouldBroadcast')->toContain("PrivateChannel('leaderboard.'")
        ->and($channels)->toContain("Broadcast::channel('leaderboard.{scope}.{publicId}'");
});

test('finalization queues ranking work after commit and frontend keeps HTTP fallback', function () {
    $finalize = file_get_contents(app_path('Actions/Exam/FinalizeExamAttempt.php'));
    $job = file_get_contents(app_path('Jobs/RefreshLeaderboardsForAttempt.php'));
    $script = file_get_contents(resource_path('js/app.js'));

    expect($finalize)->toContain('RefreshLeaderboardsForAttempt::dispatch')->toContain('afterCommit()')
        ->and($job)->toContain("onQueue('ranking')")
        ->and($script)->toContain("listen('.leaderboard.updated'")
        ->toContain('setInterval(() => void this.refresh(), 15000)')
        ->toContain('Pembaruan tertunda · data terakhir tetap ditampilkan');
});
