<?php

use App\Console\Commands\DemoSeedCommand;

test('canonical demo persona matrix is complete and uses reserved test domains', function () {
    $emails = DemoSeedCommand::personaEmails();

    expect($emails)->toHaveCount(14)
        ->and(array_unique($emails))->toHaveCount(14);
    foreach ($emails as $email) {
        expect($email)->toEndWith('@career.test');
    }
});

test('demo fixture source covers ranking reports free samples and safe password handling', function () {
    $scenario = file_get_contents(database_path('seeders/DemoScenarioSeeder.php'));
    $exam = file_get_contents(database_path('seeders/ExamBuilderDemoSeeder.php'));
    $recording = file_get_contents(database_path('seeders/RecordingDemoSeeder.php'));
    $command = file_get_contents(app_path('Console/Commands/DemoSeedCommand.php'));

    expect($scenario)->toContain('range(1, 30)')
        ->toContain('demo-report-open')
        ->toContain('demo-report-triaged')
        ->toContain('demo-report-resolved-fixed')
        ->toContain('demo-report-rejected')
        ->toContain('RebuildExamLeaderboard')
        ->toContain('RebuildSeasonLeaderboard')
        ->and($exam)->toContain('FREE_SAMPLE_STAGE1_BOOSTER_01')
        ->and($recording)->toContain('Rekaman Contoh Gratis')
        ->and($command)->toContain('Password comes from DEMO_PASSWORD and is never printed.')
        ->not->toContain('config(\'demo.password\')');
});

test('demo bootstrap commands are registered', function () {
    $this->artisan('list --raw')->expectsOutputToContain('demo:seed')->expectsOutputToContain('app:bootstrap-demo')->assertSuccessful();
});
