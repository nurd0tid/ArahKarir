<?php

it('renders server-paginated desktop tables and mobile cards from the same records', function () {
    $this->get('/ui/admin/patterns')
        ->assertOk()
        ->assertSee('Tabel, filter, dan bounded actions')
        ->assertSee('role="region"', false)
        ->assertSee('md:hidden', false)
        ->assertSee('md:block', false)
        ->assertSee('page=2', false)
        ->assertSee('Validasi import soal batch 08')
        ->assertSee('Jadwal kelas Tahap 2');

    $this->get('/ui/admin/patterns?page=2')
        ->assertOk()
        ->assertSee('Pemeriksaan recording kelas')
        ->assertDontSee('Validasi import soal batch 08');
});

it('keeps filter state in query strings and exposes a mobile filter sheet', function () {
    $this->get('/ui/admin/patterns?q=review&status=review')
        ->assertOk()
        ->assertSee('2 filter aktif')
        ->assertSee('id="admin-patterns-filter-sheet"', false)
        ->assertSee('aria-labelledby="admin-patterns-filter-title"', false)
        ->assertSee('State disimpan pada URL')
        ->assertSee('value="review"', false);
});

it('renders explicit loading empty error and success states', function () {
    $this->get('/ui/admin/patterns-loading')->assertOk()->assertSee('aria-busy="true"', false)->assertSee('Memuat data admin');
    $this->get('/ui/admin/patterns-empty')->assertOk()->assertSee('Tidak ada tugas yang cocok');
    $this->get('/ui/admin/patterns-error')->assertOk()->assertSee('Daftar gagal dimuat')->assertSee('data-validation-summary', false);
    $this->get('/ui/admin/patterns')->assertOk()->assertSee('Filter dimuat dan state URL siap dibagikan.');
});

it('provides bounded modal and destructive confirmation accessibility contracts', function () {
    $this->get('/ui/admin/patterns')
        ->assertOk()
        ->assertSee('id="admin-bounded-modal"', false)
        ->assertSee('aria-labelledby="admin-bounded-modal-title"', false)
        ->assertSee('data-autofocus', false)
        ->assertSee('data-confirm-action', false)
        ->assertSee('Arsipkan tugas terpilih?')
        ->assertSee('Tugas hilang dari antrean aktif, tetapi bukti audit dan riwayat tetap disimpan.');
});
