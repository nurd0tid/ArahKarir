<?php

use App\Contracts\Season\SeasonEntitlementChecker;
use App\Enums\SeasonStatus;
use App\Models\Season;
use App\Models\User;
use App\Services\Season\SeasonAccessResolver;

function seasonForAccess(array $overrides = []): Season
{
    return new Season(array_merge([
        'name' => 'PCPM 41',
        'status' => SeasonStatus::Active,
        'is_selectable' => true,
        'requires_entitlement' => false,
    ], $overrides));
}

function seasonAccessResolver(bool $allowed): SeasonAccessResolver
{
    return new SeasonAccessResolver(new class($allowed) implements SeasonEntitlementChecker
    {
        public function __construct(private readonly bool $allowed) {}

        public function allows(User $user, string $entitlementCode): bool
        {
            return $this->allowed;
        }
    });
}

it('allows a visible public current season', function () {
    $decision = seasonAccessResolver(false)->resolve(new User, seasonForAccess());

    expect($decision->visible)->toBeTrue()
        ->and($decision->allowed)->toBeTrue()
        ->and($decision->reasonCode)->toBeNull();
});

it('hides draft and non-selectable seasons from direct access', function (Season $season) {
    $decision = seasonAccessResolver(true)->resolve(new User, $season);

    expect($decision->visible)->toBeFalse()
        ->and($decision->allowed)->toBeFalse()
        ->and($decision->reasonCode)->toBe('SEASON_NOT_VISIBLE');
})->with([
    'draft' => fn () => seasonForAccess(['status' => SeasonStatus::Draft]),
    'not selectable' => fn () => seasonForAccess(['is_selectable' => false]),
]);

it('fails closed for a protected historical season without entitlement', function () {
    $season = seasonForAccess([
        'status' => SeasonStatus::Archived,
        'requires_entitlement' => true,
        'required_entitlement_code' => 'season.pcpm40.read',
    ]);
    $decision = seasonAccessResolver(false)->resolve(new User, $season);

    expect($decision->visible)->toBeTrue()
        ->and($decision->allowed)->toBeFalse()
        ->and($decision->reasonCode)->toBe('SEASON_ENTITLEMENT_REQUIRED');
});

it('allows a protected season only through the entitlement checker contract', function () {
    $season = seasonForAccess([
        'status' => SeasonStatus::Archived,
        'requires_entitlement' => true,
        'required_entitlement_code' => 'season.pcpm40.read',
    ]);

    expect(seasonAccessResolver(true)->resolve(new User, $season)->allowed)->toBeTrue();
});
