<?php

use App\Contracts\Season\SeasonEntitlementChecker;
use App\Enums\RoleName;
use App\Models\Season;
use App\Models\User;
use App\Models\UserSeasonPreference;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ReferenceProfileDataSeeder;

function seasonDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (seasonDatabaseTestsEnabled()) {
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(RbacSeeder::class);
        $this->seed(ReferenceProfileDataSeeder::class);
    }
});

function seasonMember(array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'email_verified_at' => now(),
        'account_status' => 'active',
    ], $overrides));
    $user->assignRole(RoleName::Member->value);

    return $user;
}

/** @return array<string, mixed> */
function validSeasonPayload(array $overrides = []): array
{
    return array_merge([
        'code' => 'PROGRAM-2027',
        'name' => 'Program 2027',
        'year' => 2027,
        'status' => 'active',
        'starts_at' => '2027-01-01T00:00',
        'ends_at' => '2027-12-31T23:59',
        'display_order' => 30,
        'is_default' => '0',
        'is_selectable' => '1',
        'requires_entitlement' => '0',
        'required_entitlement_code' => null,
    ], $overrides);
}

it('switches the public current season durably and idempotently', function () {
    $member = seasonMember();
    $current = Season::query()->where('code', 'PCPM-41')->firstOrFail();

    $this->actingAs($member)->postJson(route('member.seasons.activate', $current->public_id))
        ->assertOk()
        ->assertJsonPath('code', 'SEASON_ACTIVE_UPDATED')
        ->assertJsonPath('data.season.id', $current->public_id);
    $this->actingAs($member)->post(route('member.seasons.activate', $current->public_id))
        ->assertRedirect(route('member.dashboard'));

    expect(UserSeasonPreference::query()->whereBelongsTo($member)->count())->toBe(1)
        ->and(UserSeasonPreference::query()->whereBelongsTo($member)->sole()->season_id)->toBe($current->getKey());
})->skip(fn (): bool => ! seasonDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('redirects historical access to its package and never changes preference without entitlement', function () {
    $member = seasonMember();
    $current = Season::query()->where('code', 'PCPM-41')->firstOrFail();
    $historical = Season::query()->where('code', 'PCPM-40')->firstOrFail();
    $member->seasonPreference()->create([
        'season_id' => $current->getKey(), 'selected_at' => now(),
    ]);

    $this->actingAs($member)->post(route('member.seasons.activate', $historical->public_id))
        ->assertRedirect(route('member.packages.season', $historical->public_id));
    $this->actingAs($member)->get(route('member.seasons.show', $historical->public_id))
        ->assertRedirect(route('member.packages.season', $historical->public_id));
    $this->actingAs($member)->postJson(route('member.seasons.activate', $historical->public_id))
        ->assertForbidden()
        ->assertJsonPath('code', 'SEASON_ENTITLEMENT_REQUIRED')
        ->assertJsonPath('data.action', 'view_package');

    expect(UserSeasonPreference::query()->whereBelongsTo($member)->sole()->season_id)->toBe($current->getKey());
})->skip(fn (): bool => ! seasonDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('allows entitled historical context through the checker boundary', function () {
    $this->app->instance(SeasonEntitlementChecker::class, new class implements SeasonEntitlementChecker
    {
        public function allows(User $user, string $entitlementCode): bool
        {
            return $entitlementCode === 'season.pcpm40.read';
        }
    });
    $member = seasonMember();
    $historical = Season::query()->where('code', 'PCPM-40')->firstOrFail();

    $this->actingAs($member)->get(route('member.seasons.show', $historical->public_id))
        ->assertOk()
        ->assertSee('Jadikan season aktif');
    $this->actingAs($member)->post(route('member.seasons.activate', $historical->public_id))
        ->assertRedirect(route('member.dashboard'));

    expect(UserSeasonPreference::query()->whereBelongsTo($member)->sole()->season_id)->toBe($historical->getKey());
})->skip(fn (): bool => ! seasonDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('returns the catalog code for hidden or unknown direct season access', function () {
    $member = seasonMember();
    $draft = Season::query()->create([
        'code' => 'DRAFT-ONE', 'name' => 'Draft One', 'year' => 2028, 'status' => 'draft',
        'is_default' => false, 'is_selectable' => true, 'display_order' => 99, 'requires_entitlement' => false,
    ]);

    $this->actingAs($member)->getJson(route('member.seasons.show', $draft->public_id))
        ->assertNotFound()->assertJsonPath('code', 'SEASON_NOT_VISIBLE');
    $this->actingAs($member)->postJson(route('member.seasons.activate', '01K3M9T7QK0000000000000000'))
        ->assertNotFound()->assertJsonPath('code', 'SEASON_NOT_VISIBLE');
})->skip(fn (): bool => ! seasonDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('keeps season selection available to a verified incomplete member', function () {
    $member = seasonMember();
    $current = Season::query()->where('code', 'PCPM-41')->firstOrFail();

    $this->actingAs($member)->post(route('member.seasons.activate', $current->public_id))
        ->assertRedirect(route('member.dashboard'));

    expect($member->memberProfile()->exists())->toBeFalse()
        ->and($member->seasonPreference()->exists())->toBeTrue();
})->skip(fn (): bool => ! seasonDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('provides permission-protected admin create update and archive behavior', function () {
    $admin = seasonMember(['email' => 'season.admin@example.test']);
    $admin->syncRoles([RoleName::Admin->value]);
    $unauthorized = seasonMember(['email' => 'ordinary.member@example.test']);

    $this->actingAs($unauthorized)->get(route('admin.seasons.index'))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.seasons.store'), validSeasonPayload())
        ->assertRedirect();

    $season = Season::query()->where('code', 'PROGRAM-2027')->firstOrFail();
    $this->actingAs($admin)->put(route('admin.seasons.update', $season), validSeasonPayload([
        'name' => 'Program Karier 2027',
        'is_default' => '1',
    ]))->assertRedirect(route('admin.seasons.edit', $season));

    expect($season->refresh()->name)->toBe('Program Karier 2027')
        ->and($season->is_default)->toBeTrue()
        ->and(Season::query()->where('is_default', true)->count())->toBe(1);

    $this->actingAs($admin)->from(route('admin.seasons.index'))->delete(route('admin.seasons.destroy', $season))
        ->assertRedirect(route('admin.seasons.index'))->assertSessionHasErrors('season');
})->skip(fn (): bool => ! seasonDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('seeds both active and historical season fixtures idempotently', function () {
    $this->seed(ReferenceProfileDataSeeder::class);

    expect(Season::query()->count())->toBe(2)
        ->and(Season::query()->where('code', 'PCPM-41')->where('is_default', true)->exists())->toBeTrue()
        ->and(Season::query()->where('code', 'PCPM-40')->where('requires_entitlement', true)->exists())->toBeTrue();
})->skip(fn (): bool => ! seasonDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
