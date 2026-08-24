<?php

it('renders the public design-system preview with explicit interface states', function () {
    $response = $this->get('/ui/public');

    $response
        ->assertOk()
        ->assertSee('Fondasi UI · ArahKarier')
        ->assertSee('Loading / skeleton')
        ->assertSee('Success state')
        ->assertSee('Belum ada aktivitas')
        ->assertSee('Akses paket diperlukan')
        ->assertSee('Masukkan format email yang valid.')
        ->assertSee('01K-DEMO-SAFE-ID')
        ->assertSee('id="foundation-modal"', false)
        ->assertSee('data-confirm-action', false)
        ->assertDontSee('name="robots" content="noindex,nofollow"', false);
});

it('renders the member shell as a noindex responsive application surface', function () {
    $response = $this->get('/ui/member');

    $response
        ->assertOk()
        ->assertSee('Selamat datang, Nadia')
        ->assertSee('aria-label="Navigasi member"', false)
        ->assertSee('id="member-navigation"', false)
        ->assertSee('name="robots" content="noindex,nofollow"', false)
        ->assertSee('Lewati ke konten');
});

it('renders the admin shell as a noindex permission-aware surface', function () {
    $response = $this->get('/ui/admin');

    $response
        ->assertOk()
        ->assertSee('System overview')
        ->assertSee('aria-label="Navigasi backoffice"', false)
        ->assertSee('id="admin-navigation"', false)
        ->assertSee('Menu mengikuti permission aktif')
        ->assertSee('name="robots" content="noindex,nofollow"', false)
        ->assertSee('Lewati ke konten');
});

it('provides a global reduced motion fallback including skeleton shimmer', function () {
    $styles = file_get_contents(resource_path('css/app.css'));

    expect($styles)
        ->toContain('@media (prefers-reduced-motion: reduce)')
        ->toContain('animation-duration: 0.01ms !important')
        ->toContain('.ui-skeleton::after')
        ->toContain('display: none');
});
