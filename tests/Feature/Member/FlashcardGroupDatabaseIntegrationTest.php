<?php

use App\Models\Flashcard;
use App\Models\FlashcardCategory;
use App\Models\FlashcardDeck;
use App\Models\LearningGroup;
use App\Models\LearningGroupJoinEvent;
use App\Models\LearningGroupSecret;
use App\Models\Season;
use App\Models\User;
use Database\Seeders\FlashcardGroupDemoSeeder;

function flashcardGroupDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (flashcardGroupDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        config()->set('commerce.entitlement_cache_store', 'array');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(FlashcardGroupDemoSeeder::class);
    }
});

it('seeds flashcard and group learning data idempotently with separated secrets', function () {
    $this->seed(FlashcardGroupDemoSeeder::class);

    expect(FlashcardCategory::query()->count())->toBe(8)
        ->and(FlashcardDeck::query()->count())->toBe(8)
        ->and(Flashcard::query()->count())->toBe(32)
        ->and(LearningGroup::query()->count())->toBe(3)
        ->and(LearningGroupSecret::query()->count())->toBe(3)
        ->and(LearningGroup::query()->where('is_free', true)->count())->toBe(2);
})->skip(fn (): bool => ! flashcardGroupDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('archives obsolete demo groups so only the three canonical choices remain published', function () {
    $season = Season::query()->where('is_default', true)->firstOrFail();
    $legacy = LearningGroup::query()->create([
        'season_id' => $season->getKey(),
        'provider' => 'telegram',
        'name' => 'Komunitas Telegram Gratis',
        'summary' => 'Fixture lama yang tidak lagi menjadi pilihan canonical.',
        'status' => 'published',
        'is_free' => true,
        'display_order' => 99,
        'published_at' => now(),
    ]);

    $this->seed(FlashcardGroupDemoSeeder::class);

    expect($legacy->refresh()->status->value)->toBe('archived')
        ->and(LearningGroup::query()->where('status', 'published')->pluck('name')->sort()->values()->all())->toBe([
            'Telegram Gratis',
            'WhatsApp Gratis',
            'WhatsApp Premium',
        ]);
})->skip(fn (): bool => ! flashcardGroupDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('returns only configured free preview cards and never hidden cards', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $deck = FlashcardDeck::query()->where('free_preview_limit', 2)->firstOrFail();
    $hidden = $deck->cards()->orderBy('display_order')->skip(2)->firstOrFail();

    $catalog = $this->actingAs($free)->getJson(route('api.v1.learning.flashcards.index'));
    $catalog->assertOk()->assertJsonPath('code', 'FLASHCARD_DECKS_LISTED');
    expect($catalog->getContent())->not->toContain('front_html')->not->toContain('back_html')->not->toContain((string) $hidden->back_html);

    $cards = $this->actingAs($free)->getJson(route('api.v1.learning.flashcards.cards', $deck));
    $cards->assertOk()->assertJsonPath('data.access', 'preview')->assertJsonCount(2, 'data.items');
    expect($cards->getContent())->not->toContain((string) $hidden->front_html)->not->toContain((string) $hidden->back_html);
})->skip(fn (): bool => ! flashcardGroupDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('rejects a locked deck while complete member receives every card', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $complete = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $locked = FlashcardDeck::query()->where('free_preview_limit', 0)->firstOrFail();
    $preview = FlashcardDeck::query()->where('free_preview_limit', 2)->firstOrFail();

    $this->actingAs($free)->getJson(route('api.v1.learning.flashcards.cards', $locked))
        ->assertForbidden()->assertJsonPath('code', 'ENTITLEMENT_MISSING')->assertJsonPath('data', null);
    $this->actingAs($complete)->getJson(route('api.v1.learning.flashcards.cards', $preview))
        ->assertOk()->assertJsonPath('data.access', 'full')->assertJsonCount(4, 'data.items');
})->skip(fn (): bool => ! flashcardGroupDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('keeps all group invite secrets out of catalog payloads', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $response = $this->actingAs($free)->getJson(route('api.v1.learning.groups.index'));

    $response->assertOk()->assertJsonPath('code', 'LEARNING_GROUPS_LISTED')->assertJsonCount(3, 'data.items');
    expect($response->getContent())
        ->not->toContain('example.test/groups')
        ->not->toContain('invite_url')
        ->not->toContain('invite_url_encrypted');
})->skip(fn (): bool => ! flashcardGroupDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('authorizes group join before loading secret and records successful redirect', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $complete = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $freeGroup = LearningGroup::query()->where('is_free', true)->firstOrFail();
    $premium = LearningGroup::query()->where('is_free', false)->firstOrFail();

    $this->actingAs($free)->post(route('member.groups.join', $premium))
        ->assertRedirect(route('member.packages.index'));
    expect(LearningGroupJoinEvent::query()->count())->toBe(0);

    $this->actingAs($free)->post(route('member.groups.join', $freeGroup))
        ->assertRedirect((string) config('learning.demo_group_urls.telegram_free'));
    $this->actingAs($complete)->post(route('member.groups.join', $premium))
        ->assertRedirect((string) config('learning.demo_group_urls.whatsapp_premium'));
    expect(LearningGroupJoinEvent::query()->count())->toBe(2);
})->skip(fn (): bool => ! flashcardGroupDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
