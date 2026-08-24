<?php

use App\Services\Performance\MemberPerformanceAnalyticsService;

test('performance analytics compares member score and duration with cohort averages', function () {
    $analytics = app(MemberPerformanceAnalyticsService::class)->fromRows([
        ['label' => 'Tryout 1', 'score' => 80, 'average_score' => 75, 'duration_seconds' => 600, 'average_duration_seconds' => 660],
        ['label' => 'Tryout 2', 'score' => 90, 'average_score' => 80, 'duration_seconds' => 540, 'average_duration_seconds' => 600],
    ]);

    expect($analytics['empty'])->toBeFalse()
        ->and($analytics['summary'])->toMatchArray([
            'completed_attempts' => 2,
            'average_score' => 85.0,
            'cohort_average_score' => 77.5,
            'score_delta' => 7.5,
            'average_duration_seconds' => 570,
            'cohort_average_duration_seconds' => 630,
            'duration_delta_seconds' => -60,
        ])
        ->and($analytics['series']['labels'])->toBe(['Tryout 1', 'Tryout 2']);
});

test('performance analytics returns a stable empty contract', function () {
    $analytics = app(MemberPerformanceAnalyticsService::class)->fromRows([]);

    expect($analytics['empty'])->toBeTrue()
        ->and($analytics['summary']['completed_attempts'])->toBe(0)
        ->and($analytics['series']['score'])->toBe([]);
});
