<?php

test('free member avatar widget shows auditable xp progress and upgrade path', function () {
    $this->get('/ui/member/dashboard-free')->assertOk()
        ->assertSee('data-xp-avatar-widget', false)
        ->assertSee('data-access-tier="free"', false)
        ->assertSee('Level 0 · Pemula')
        ->assertSee('20 XP terkumpul')
        ->assertSee('25 XP lagi')
        ->assertSee('aria-valuenow="44"', false)
        ->assertSee('preset-male.png', false)
        ->assertSee('Free Member')
        ->assertSee('Lihat paket');
});

test('paid member avatar widget shows package state without upgrade pressure', function () {
    $response = $this->get('/ui/member/dashboard-paid')->assertOk()
        ->assertSee('data-access-tier="paid"', false)
        ->assertSee('Level 2 · Pejuang')
        ->assertSee('340 XP terkumpul')
        ->assertSee('10 XP lagi')
        ->assertSee('Paket aktif')
        ->assertSee('preset-female.png', false)
        ->assertSee('Skin progres aktif bersama paketmu.');

    $widget = str($response->getContent())->after('data-xp-avatar-widget')->before('</aside>')->toString();
    expect($widget)->not->toContain('Lihat paket');
});

test('onboarding dashboard keeps a safe free xp state', function () {
    $this->get('/ui/member/onboarding')->assertOk()
        ->assertSee('data-xp-avatar-widget', false)
        ->assertSee('Free Member')
        ->assertSee('Lengkapi data diri untuk mulai belajar');
});
