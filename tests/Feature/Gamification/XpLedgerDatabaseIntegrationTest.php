<?php

use App\Actions\Gamification\AwardXp;
use App\Enums\SeasonStatus;
use App\Enums\XpEventType;
use App\Enums\XpSourceType;
use App\Exceptions\GamificationException;
use App\Models\Season;
use App\Models\User;
use App\Models\XpLedgerEntry;
use App\Services\Gamification\MemberXpResolver;

beforeEach(function () {
    if (filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL)) {
        $this->artisan('migrate:fresh')->assertExitCode(0);
    }
});

it('persists one xp event for duplicate delivery and resolves season progress', function () {
    $user = User::factory()->create();
    $season = Season::query()->create(['code' => 'XP-TEST', 'name' => 'Season XP Test', 'year' => 2026, 'status' => SeasonStatus::Active, 'is_default' => false, 'is_selectable' => true, 'display_order' => 1, 'requires_entitlement' => false]);
    $award = app(AwardXp::class);

    $first = $award->execute($user, XpEventType::ExamCompleted, XpSourceType::ExamAttempt, 99, 100, 'test:exam:99', $season);
    $second = $award->execute($user, XpEventType::ExamCompleted, XpSourceType::ExamAttempt, 99, 100, 'test:exam:99', $season);

    expect($first->idempotent)->toBeFalse()
        ->and($second->idempotent)->toBeTrue()
        ->and(XpLedgerEntry::query()->count())->toBe(1)
        ->and(app(MemberXpResolver::class)->resolve($user, $season)->xp)->toBe(100);
})->skip(fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL), 'Requires the configured PostgreSQL test database.');

it('rejects reuse of an idempotency key for a different award', function () {
    $user = User::factory()->create();
    $award = app(AwardXp::class);
    $award->execute($user, XpEventType::ProfileCompleted, XpSourceType::Profile, 11, 25, 'test:profile:11');

    expect(fn () => $award->execute($user, XpEventType::ProfileCompleted, XpSourceType::Profile, 11, 30, 'test:profile:11'))
        ->toThrow(GamificationException::class, 'Idempotency key XP telah digunakan oleh event berbeda.');
})->skip(fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL), 'Requires the configured PostgreSQL test database.');
