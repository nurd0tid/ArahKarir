<?php

it('renders meaningful homepage content and canonical anchors from the server', function () {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('Belajar terarah untuk langkah karier yang')
        ->assertSee('id="keunggulan"', false)
        ->assertSee('id="paket-belajar"', false)
        ->assertSee('id="faq"', false)
        ->assertSee('href="'.url('/#keunggulan').'"', false)
        ->assertSee('href="'.url('/#paket-belajar').'"', false)
        ->assertSee('href="'.url('/#faq').'"', false)
        ->assertSee('onclick="document.getElementById(\'public-navigation\').close()"', false)
        ->assertSee('Satu alur belajar, banyak cara untuk berkembang')
        ->assertSee('Paket terbaik untuk fokus belajarmu')
        ->assertSee('Belajar bersama mentor sesuai fokusmu')
        ->assertSee('mentor-primary.webp', false)
        ->assertSee('mentor-primary-wave.webp', false)
        ->assertSee('mentor-guest.webp', false)
        ->assertSee('mentor-guest-point.webp', false)
        ->assertSee('flex h-full flex-col', false)
        ->assertSee('Siap menyusun langkah belajar pertamamu?');

    expect(substr_count($response->getContent(), '<h1'))->toBe(1);
});

it('uses image-led public page headers instead of icon-only hero tiles', function (string $path, string $image) {
    $this->get($path)
        ->assertOk()
        ->assertSee($image, false)
        ->assertSee('data-public-page-hero-image', false);
})->with([
    'about' => ['/tentang-kami', 'hero-team.webp'],
    'consumer service' => ['/layanan-konsumen', 'cta-student.webp'],
    'terms' => ['/terms', 'cta-professionals.webp'],
    'privacy' => ['/privacy', 'cta-professionals.webp'],
]);

it('renders homepage SEO metadata and visible FAQ structured data', function () {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('<meta name="description"', false)
        ->assertSee('<meta name="robots" content="index,follow">', false)
        ->assertSee('<link rel="canonical" href="'.url('/').'">', false)
        ->assertSee('<meta property="og:type" content="website">', false)
        ->assertSee('<meta property="og:image" content="'.asset('images/social-card.png').'">', false)
        ->assertSee('<meta property="og:image:width" content="1200">', false)
        ->assertSee('<meta property="og:image:height" content="630">', false)
        ->assertSee('<script type="application/ld+json">', false)
        ->assertSee('"@type":"FAQPage"', false)
        ->assertSee('aria-expanded="true"', false)
        ->assertSee('Apakah saya bisa mulai tanpa paket berbayar?')
        ->assertSee('Akun Free tetap dapat menemukan katalog semua tahap');
});

it('renders a configurable footer without fabricated contact details', function () {
    config()->set('site.contact.email', null);
    config()->set('site.contact.whatsapp_url', null);

    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('Tentang Kami')
        ->assertSee('Layanan Konsumen')
        ->assertSee('Kebijakan Privasi')
        ->assertSee('Instagram')
        ->assertSee('TikTok')
        ->assertSee((string) now()->year)
        ->assertDontSee('mailto:', false)
        ->assertDontSee('Hubungi via WhatsApp');
});
