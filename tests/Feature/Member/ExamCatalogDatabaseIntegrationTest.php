<?php

use App\Models\ExamSet;
use App\Models\User;
use App\Services\Exam\MemberExamCatalog;
use App\Services\Season\MemberSeasonContextResolver;
use Database\Seeders\ExamBuilderDemoSeeder;

function examCatalogDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (examCatalogDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        config()->set('commerce.entitlement_cache_store', 'array');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(ExamBuilderDemoSeeder::class);
    }
});

it('keeps all published sets discoverable while marking free member access safely', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $season = app(MemberSeasonContextResolver::class)->resolve($free)->activeSeason;
    $cards = app(MemberExamCatalog::class)->cards($free, $season);

    expect($cards)->toHaveCount(5)
        ->and(collect($cards)->firstWhere('title', 'Tryout Gratis Tahap 1')?->accessState)->toBe('available_free')
        ->and(collect($cards)->firstWhere('title', 'Tryout Premium Tahap 1')?->accessState)->toBe('locked_subscription')
        ->and(collect($cards)->firstWhere('title', 'Booster Kecepatan Tahap 3')?->accessState)->toBe('locked_subscription');
    $payload = json_encode(collect($cards)->map->toSafeArray()->all(), JSON_THROW_ON_ERROR);
    expect($payload)->not->toContain('instruction')->not->toContain('question')->not->toContain('feature_key')->not->toContain('answer_key');
})->skip(fn (): bool => ! examCatalogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('allows free detail and redirects free member away from premium instructions', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $freeExam = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->firstOrFail();
    $premiumExam = ExamSet::query()->where('code', 'PREMIUM_STAGE1_TRYOUT_01')->firstOrFail();

    $this->actingAs($free)->get(route('member.exams.show', $freeExam))->assertOk()->assertSee('Petunjuk umum tryout');
    $locked = $this->actingAs($free)->get(route('member.exams.show', $premiumExam))->assertRedirect(route('member.packages.index'));
    expect($locked->getContent())->not->toContain('Petunjuk')->not->toContain('question');
})->skip(fn (): bool => ! examCatalogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('allows entitled member to open the exact published instruction versions', function () {
    $member = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $exam = ExamSet::query()->where('code', 'PREMIUM_STAGE1_TRYOUT_01')->firstOrFail();
    $response = $this->actingAs($member)->get(route('member.exams.show', $exam))->assertOk()->assertSee('data-instruction-version=', false);

    expect($response->getContent())->not->toContain('correct_answer')->not->toContain('answer_key');
})->skip(fn (): bool => ! examCatalogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('renders the immutable publication rather than unpublished authoring changes', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $exam = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->firstOrFail();
    $exam->forceFill(['title' => 'Judul draft yang belum dipublikasikan'])->save();
    $season = app(MemberSeasonContextResolver::class)->resolve($free)->activeSeason;
    $cards = app(MemberExamCatalog::class)->cards($free, $season);

    expect(collect($cards)->firstWhere('publicId', $exam->public_id)?->title)->toBe('Tryout Gratis Tahap 1');
})->skip(fn (): bool => ! examCatalogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
