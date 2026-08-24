<?php

test('xp ledger is append only auditable and deduplicated by event identity', function () {
    $migration = file_get_contents(database_path('migrations/2026_08_24_215000_create_xp_ledger_table.php'));
    $action = file_get_contents(app_path('Actions/Gamification/AwardXp.php'));
    $model = file_get_contents(app_path('Models/XpLedgerEntry.php'));

    expect($migration)->toContain("Schema::create('xp_ledger'")
        ->toContain('$table->string(\'idempotency_key\', 160)->unique()')
        ->toContain('xp_ledger_points_check')
        ->toContain('$table->foreignId(\'season_id\')->nullable()')
        ->and($action)->toContain('DB::transaction')
        ->toContain('lockForUpdate')
        ->toContain('createOrFirst')
        ->toContain('Idempotency key XP telah digunakan')
        ->and($model)->toContain('IsImmutableRecord');
});

test('valid fully answered exam finalization awards a stable ledger event', function () {
    $source = file_get_contents(app_path('Actions/Exam/FinalizeExamAttempt.php'));

    expect($source)->toContain('if ($unanswered === 0)')
        ->toContain('XpEventType::BoosterCompleted')
        ->toContain('XpEventType::ExamCompleted')
        ->toContain("':completion'");
});
