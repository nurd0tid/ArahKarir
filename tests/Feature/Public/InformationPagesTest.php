<?php

it('renders all public information and legal pages as indexed SSR documents', function (string $path, string $heading) {
    $response = $this->get($path);

    $response
        ->assertOk()
        ->assertSee($heading)
        ->assertSee('<meta name="robots" content="index,follow">', false)
        ->assertSee('<link rel="canonical" href="'.url($path).'">', false)
        ->assertSee('Lewati ke konten')
        ->assertSee('ArahKarier');

    expect(substr_count($response->getContent(), '<h1'))->toBe(1);
})->with([
    'about' => ['/tentang-kami', 'Membuat proses belajar terasa lebih jelas'],
    'consumer service' => ['/layanan-konsumen', 'Layanan Konsumen'],
    'terms' => ['/terms', 'Syarat & Ketentuan'],
    'privacy' => ['/privacy', 'Kebijakan Privasi'],
]);

it('renders revision metadata and structured legal sections', function () {
    $this->get('/terms')
        ->assertOk()
        ->assertSee('terms-v1.0')
        ->assertSee('id="integritas"', false)
        ->assertSee('Redirect browser bukan bukti pembayaran');

    $this->get('/privacy')
        ->assertOk()
        ->assertSee('privacy-v1.0')
        ->assertSee('id="hak"', false)
        ->assertSee('Undang-Undang Nomor 27 Tahun 2022');
});

it('keeps a functional ticket path when no external contact channel is configured', function () {
    config()->set('site.contact.email', null);
    config()->set('site.contact.whatsapp_url', null);
    config()->set('site.contact.telegram_url', null);

    $this->get('/layanan-konsumen')
        ->assertOk()
        ->assertSee('Kanal eksternal sedang diperbarui')
        ->assertSee('Masuk sebagai member')
        ->assertSee('href="'.route('login').'"', false)
        ->assertDontSee('mailto:', false)
        ->assertDontSee('Buka percakapan');
});

it('renders configured WhatsApp Telegram and email service channels', function () {
    config()->set('site.contact.email', 'support@example.test');
    config()->set('site.contact.whatsapp_url', 'https://www.whatsapp.com/');
    config()->set('site.contact.telegram_url', 'https://telegram.org/');

    $this->get('/layanan-konsumen')->assertOk()
        ->assertSee('WhatsApp')
        ->assertSee('Telegram Group')
        ->assertSee('support@example.test');
});

it('uses the image-led reference hierarchy without stretching the consumer hero', function () {
    $this->get('/layanan-konsumen')->assertOk()
        ->assertSee('data-consumer-hero-image', false)
        ->assertSee('object-contain object-bottom', false)
        ->assertSee('Butuh bantuan teknis?')
        ->assertSee('Buat tiket melalui akunmu')
        ->assertSee('Ikuti kabar ArahKarir');
});
