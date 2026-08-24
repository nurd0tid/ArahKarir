<?php

use App\Models\LearningResource;
use App\Models\Stage;
use App\Models\User;
use Database\Seeders\LearningDemoSeeder;

function learningCatalogDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (learningCatalogDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        config()->set('commerce.entitlement_cache_store', 'array');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(LearningDemoSeeder::class);
    }
});

it('seeds three stages and five safe resource shells per stage idempotently', function () {
    $this->seed(LearningDemoSeeder::class);

    expect(Stage::query()->count())->toBe(3)
        ->and(LearningResource::query()->count())->toBe(15)
        ->and(LearningResource::query()->whereNotNull('required_feature_id')->count())->toBe(14)
        ->and(LearningResource::query()->where('is_free', true)->count())->toBe(1);
})->skip(fn (): bool => ! learningCatalogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('keeps stage discovery open to free and incomplete members', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $incomplete = User::query()->where('email', 'member.incomplete@career.test')->firstOrFail();

    foreach ([$free, $incomplete] as $member) {
        $this->actingAs($member)->get(route('member.learning.index'))
            ->assertOk()->assertSee('Tahap 1')->assertSee('Tahap 2')->assertSee('Tahap 3');
    }
})->skip(fn (): bool => ! learningCatalogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('returns locked catalog DTOs without protected fields or entitlement keys', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $stage = Stage::query()->where('code', 'STAGE_2')->firstOrFail();

    $response = $this->actingAs($free)->getJson(route('api.v1.learning.stages.resources', $stage));
    $response->assertOk()->assertJsonPath('code', 'LEARNING_CATALOG_LISTED')->assertJsonCount(5, 'data.items');
    expect($response->json('data.items.1.access_state'))->toBe('locked_subscription')
        ->and($response->getContent())->not->toContain('required_feature')->not->toContain('stage.2.booster.execute')->not->toContain('join_url')->not->toContain('zoom.us')->not->toContain('private_url');
})->skip(fn (): bool => ! learningCatalogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('allows free and entitled shells while redirecting locked direct URLs', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $subscriber = User::query()->where('email', 'member.stage1@career.test')->firstOrFail();
    $stage = Stage::query()->where('code', 'STAGE_1')->firstOrFail();
    $tryout = $stage->resources()->where('resource_type', 'tryout')->firstOrFail();
    $booster = $stage->resources()->where('resource_type', 'booster')->firstOrFail();

    $this->actingAs($free)->get(route('member.learning.resources.show', $tryout))->assertOk()->assertSee('Akses server terverifikasi');
    $this->actingAs($free)->get(route('member.learning.resources.show', $booster))->assertRedirect(route('member.packages.index'));
    $this->actingAs($subscriber)->get(route('member.learning.resources.show', $booster))->assertOk();
})->skip(fn (): bool => ! learningCatalogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('keeps execution profile-gated even when a free shell is discoverable', function () {
    $incomplete = User::query()->where('email', 'member.incomplete@career.test')->firstOrFail();
    $tryout = LearningResource::query()->where('is_free', true)->firstOrFail();

    $this->actingAs($incomplete)->get(route('member.learning.resources.show', $tryout))
        ->assertRedirect(route('member.dashboard'));
})->skip(fn (): bool => ! learningCatalogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
