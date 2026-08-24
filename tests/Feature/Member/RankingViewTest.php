<?php

test('global ranking preview renders top three searchable paginated privacy safe entries', function () {
    $response = $this->get('/ui/member/performance')->assertOk()
        ->assertSee('data-ranking-page', false)
        ->assertSee('Global Ranking')
        ->assertSee('Ringkasan ranking')
        ->assertSee('Tabel Ranking Overall')
        ->assertSee('Cari nama atau alias')
        ->assertSee('aria-label="Pagination ranking"', false)
        ->assertSee('Posisimu')
        ->assertSee('HTTP fallback aktif');

    expect($response->getContent())->not->toContain('@example.test')->not->toContain('phone_whatsapp')->not->toContain('user_id"');
});

test('ranking preview includes mobile cards desktop table and explicit loading empty error states', function () {
    $this->get('/ui/member/performance')->assertOk()->assertSee('md:hidden', false)->assertSee('min-w-[42rem]', false);
    $this->get('/ui/member/performance-loading')->assertOk()->assertSee('data-ranking-loading', false)->assertSee('aria-busy="true"', false);
    $this->get('/ui/member/performance-empty')->assertOk()->assertSee('Belum ada peserta teranking');
    $this->get('/ui/member/performance-error')->assertOk()->assertSee('Performa belum dapat dimuat')->assertSee('Coba lagi');
});

test('performaku member route rejects anonymous access', function () {
    $this->get('/member/performance')->assertRedirect('/login');
});
