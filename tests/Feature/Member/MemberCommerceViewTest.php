<?php

test('package preview renders server-priced plans features purchase actions and active state', function () {
    $response = $this->get('/ui/member/packages');

    $response->assertOk()
        ->assertSee('Pilih akses yang sesuai tujuanmu')
        ->assertSee('Program Lengkap')
        ->assertSee('Fokus Tahap 1')
        ->assertSee('Fokus Tahap 2')
        ->assertSee('Soal contoh gratis')
        ->assertSee('Akses Gratis')
        ->assertDontSee('Trial 7 Hari')
        ->assertSee('Direkomendasikan')
        ->assertSee('Paket aktif')
        ->assertSee('Harga pada order disalin dari harga server')
        ->assertSee('name="idempotency_key"', false)
        ->assertSee('data-loading-form', false)
        ->assertSee('data-plan-grid', false)
        ->assertSee('data-plan-card="COMPLETE"', false)
        ->assertSee(route('member.transactions.index'));
});

test('package preview provides loading empty server error and validation states', function (string $path, string $copy) {
    $response = $this->get($path)->assertOk()->assertSee($copy);

    if (str_contains($path, 'loading')) {
        $response->assertSee('aria-busy="true"', false)->assertSee('Memuat paket');
    }
    if (str_contains($path, 'validation')) {
        $response->assertSee('data-validation-summary', false)->assertSee('role="alert"', false);
    }
})->with([
    'loading' => ['/ui/member/packages-loading', 'Memuat paket'],
    'empty' => ['/ui/member/packages-empty', 'Belum ada paket tersedia'],
    'server error' => ['/ui/member/packages-error', 'Paket belum dapat dimuat'],
    'validation' => ['/ui/member/packages-validation', 'Paket tidak tersedia atau harga aktif telah berubah.'],
]);

test('transaction preview renders desktop table mobile cards statuses and numbered pagination', function () {
    $response = $this->get('/ui/member/transactions');

    $response->assertOk()
        ->assertSee('Riwayat transaksi')
        ->assertSee('Menunggu pembayaran')
        ->assertSee('Lunas')
        ->assertSee('data-transaction-table', false)
        ->assertSee('data-transaction-cards', false)
        ->assertSee('Coba bayar')
        ->assertSee('?page=2', false);

    $this->get('/ui/member/transactions?page=2')
        ->assertOk()
        ->assertSee('?page=1', false);
});

test('transaction preview provides loading empty and safe server error states', function (string $path, string $copy) {
    $this->get($path)->assertOk()->assertSee($copy);
})->with([
    'loading' => ['/ui/member/transactions-loading', 'Memuat riwayat transaksi'],
    'empty' => ['/ui/member/transactions-empty', 'Belum ada transaksi'],
    'server error' => ['/ui/member/transactions-error', 'Riwayat belum dapat dimuat'],
]);

test('member navigation points package traffic to the real protected routes', function () {
    $this->get('/ui/member/packages')
        ->assertOk()
        ->assertSee('href="'.route('member.packages.index').'"', false)
        ->assertSee('Paket Belajar');
});

test('member shell keeps its footer at the viewport bottom on short pages', function () {
    $this->get('/ui/member/packages-empty')
        ->assertOk()
        ->assertSee('class="flex min-h-dvh flex-col xl:pl-72"', false)
        ->assertSee('id="main-content" class="flex-1', false)
        ->assertSee('Progresmu tersimpan di akun.');
});

test('profile UI uses the supplied male and female image presets', function () {
    expect(public_path('images/avatar-presets/preset-male.png'))->toBeFile()
        ->and(public_path('images/avatar-presets/preset-female.png'))->toBeFile();

    $this->get('/ui/member/profile')
        ->assertOk()
        ->assertSee('preset-male.png', false)
        ->assertSee('preset-female.png', false);
});
