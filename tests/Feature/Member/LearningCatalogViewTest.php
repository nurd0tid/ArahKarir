<?php

use App\Data\Learning\LearningResourceCard;

test('learning catalog keeps all three stages discoverable', function () {
    $this->get('/ui/member/learning')->assertOk()
        ->assertSee('Tahap 1')->assertSee('Tahap 2')->assertSee('Tahap 3')
        ->assertSee('data-stage-card="STAGE_1"', false)
        ->assertSee('data-stage-card="STAGE_2"', false)
        ->assertSee('data-stage-card="STAGE_3"', false)
        ->assertSee('Isi premium baru diminta setelah server menyetujui profil dan entitlement.');
});

test('stage overview renders five module shells access states and right rail', function () {
    $response = $this->get('/ui/member/learning/stage');

    $response->assertOk()
        ->assertSee('data-resource-card="tryout"', false)
        ->assertSee('data-resource-card="booster"', false)
        ->assertSee('data-resource-card="live_class"', false)
        ->assertSee('data-resource-card="recording"', false)
        ->assertSee('data-resource-card="material"', false)
        ->assertSee('data-access-state="available_free"', false)
        ->assertSee('data-access-state="locked_subscription"', false)
        ->assertSee('data-access-state="upcoming"', false)
        ->assertSee('data-access-state="available_premium"', false)
        ->assertSee('data-access-state="locked_profile"', false)
        ->assertSee('data-learning-rail', false)
        ->assertSee('Performa')->assertSee('Flashcard')->assertSee('Avatar Nadia Aulia');

    expect($response->getContent())->not->toContain('zoom.us')->not->toContain('join_url')->not->toContain('cloudinary_public_id');
});

test('learning catalog and stage provide loading empty and safe error states', function (string $path, string $copy) {
    $this->get($path)->assertOk()->assertSee($copy);
})->with([
    'catalog loading' => ['/ui/member/learning-loading', 'Memuat Tahap 1'],
    'catalog empty' => ['/ui/member/learning-empty', 'Belum ada tahap pada season ini'],
    'catalog error' => ['/ui/member/learning-error', 'Katalog belum dapat dimuat'],
    'stage loading' => ['/ui/member/learning/stage-loading', 'Memuat modul Tahap 2'],
    'stage empty' => ['/ui/member/learning/stage-empty', 'Belum ada modul dipublikasikan'],
    'stage error' => ['/ui/member/learning/stage-error', 'Modul belum dapat dimuat'],
]);

test('safe resource DTO uses a strict public allowlist', function () {
    $card = new LearningResourceCard('01K3M9T7QK0000000000000512', 'booster', 'Booster', 'sparkles', 'Booster Tahap 2', 'Latihan aman.', 'locked_subscription', 'Paket diperlukan', 'neutral', 'Beli paket', '/member/packages', '41 paket', '410 XP', null, ['TPU']);
    $json = json_encode($card->toSafeArray(), JSON_THROW_ON_ERROR);

    expect($json)->toContain('locked_subscription')->toContain('41 paket')
        ->not->toContain('required_feature')->not->toContain('join_url')->not->toContain('private_url')->not->toContain('answer_key');
});

test('learning web and API routes remain protected without hiding preview catalog', function () {
    $this->get('/member/learning')->assertRedirect('/login');
    $this->getJson('/api/v1/learning/stages/01K3M9T7QK0000000000000502/resources')
        ->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
});
