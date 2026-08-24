<?php

use App\Data\Learning\FlashcardDeckItem;
use App\Data\Learning\LearningGroupItem;

test('flashcard preview lists CMS-style categories and explicit access states', function () {
    $response = $this->get('/ui/member/flashcards');

    $response->assertOk()
        ->assertSee('Kategori flashcard')
        ->assertSee('Hubungan Internasional')
        ->assertSee('Kebanksentralan')
        ->assertSee('Kebijakan Fiskal')
        ->assertSee('Sistem Pembayaran &amp; Keuangan', false)
        ->assertSee('data-access-state="available_preview"', false)
        ->assertSee('data-access-state="available_full"', false)
        ->assertSee('data-access-state="locked_subscription"', false);
});

test('flashcard catalog source contains metadata only and no card backs', function () {
    $response = $this->get('/ui/member/flashcards');

    expect($response->getContent())
        ->not->toContain('front_html')
        ->not->toContain('back_html')
        ->not->toContain('Apa fungsi utama diplomasi?')
        ->not->toContain('Kartu premium tersembunyi');
});

test('flashcard player renders only cards released into its preview', function () {
    $response = $this->get('/ui/member/flashcards/deck');

    $response->assertOk()->assertSee('data-flashcard-player', false)
        ->assertSee('data-card="01K3M9T7QK0000000000000621"', false)
        ->assertSee('data-card="01K3M9T7QK0000000000000622"', false)
        ->assertSee('Preview berakhir di sini')
        ->assertDontSee('01K3M9T7QK0000000000000623');
});

test('group modal provides free and locked choices without external invite urls', function () {
    $response = $this->get('/ui/member/groups');

    $response->assertOk()
        ->assertSee('data-open-group-modal', false)
        ->assertSee('learning-group-picker')
        ->assertSee('Telegram Gratis')
        ->assertSee('WhatsApp Gratis')
        ->assertSee('WhatsApp Premium')
        ->assertSee('data-access-state="available_free"', false)
        ->assertSee('data-access-state="locked_subscription"', false);
    expect($response->getContent())
        ->not->toContain('t.me/')
        ->not->toContain('chat.whatsapp.com')
        ->not->toContain('example.test/groups')
        ->not->toContain('invite_url');
});

test('member navigation opens the global learning group picker as a modal', function () {
    $response = $this->get('/ui/member/packages');

    $response->assertOk()
        ->assertSee("detail: 'learning-group-picker'", false)
        ->assertSee('learningGroupModal(', false)
        ->assertSee('data-group-modal-list', false)
        ->assertSee('Grup Belajar ArahKarier')
        ->assertDontSee('href="'.route('member.groups.index').'"', false);
});

test('flashcard and group pages provide loading empty and safe error states', function (string $path, string $copy) {
    $this->get($path)->assertOk()->assertSee($copy);
})->with([
    'flashcard loading' => ['/ui/member/flashcards-loading', 'Memuat deck 1'],
    'flashcard empty' => ['/ui/member/flashcards-empty', 'Belum ada deck pada kategori ini'],
    'flashcard error' => ['/ui/member/flashcards-error', 'Flashcard belum dapat dimuat'],
    'group loading' => ['/ui/member/groups-loading', 'Memuat pilihan grup'],
    'group empty' => ['/ui/member/groups-empty', 'Belum ada grup aktif'],
    'group error' => ['/ui/member/groups-error', 'Grup belum dapat dimuat'],
]);

test('safe flashcard and group DTOs expose strict allowlists', function () {
    $deck = new FlashcardDeckItem('deck', 'category', 'Kategori', 'Deck', 'Ringkasan', 12, 0, 'locked_subscription', 'Paket diperlukan', 'neutral', 'Lihat paket', '/member/packages');
    $group = new LearningGroupItem('group', 'whatsapp', 'WhatsApp', 'Premium', 'Ringkasan', 'locked_subscription', 'Paket diperlukan', 'neutral', 'Lihat paket', null);
    $json = json_encode(['deck' => $deck->toSafeArray(), 'group' => $group->toSafeArray()], JSON_THROW_ON_ERROR);

    expect($json)->toContain('locked_subscription')
        ->not->toContain('required_feature')
        ->not->toContain('front_html')
        ->not->toContain('back_html')
        ->not->toContain('invite_url')
        ->not->toContain('secret');
});

test('flashcard and group routes are protected for anonymous visitors', function () {
    $this->get('/member/flashcards')->assertRedirect('/login');
    $this->get('/member/groups')->assertRedirect('/login');
    $this->getJson('/api/v1/learning/flashcards')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    $this->getJson('/api/v1/learning/groups')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
});
