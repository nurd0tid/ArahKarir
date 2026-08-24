<?php

it('renders active and historical seasons with safe access labels', function () {
    $this->get('/ui/member/season-selector')
        ->assertOk()
        ->assertSee('id="season-selector"', false)
        ->assertSee('PCPM 41')
        ->assertSee('PCPM 40')
        ->assertSee('Aktif')
        ->assertSee('Historis')
        ->assertSee('Premium')
        ->assertSee('Pindah konteks program tanpa mengubah hak akses paketmu.')
        ->assertSee('data-lucide="lock-keyhole"', false);
});

it('renders responsive season admin list and form contracts', function () {
    $this->get('/ui/admin/seasons')
        ->assertOk()
        ->assertSee('Kelola konteks program')
        ->assertSee('PCPM 41')
        ->assertSee('PCPM 40')
        ->assertSee('data-confirm-action', false)
        ->assertSee('name="robots" content="noindex,nofollow"', false);

    $this->get('/ui/admin/seasons/form')
        ->assertOk()
        ->assertSee('Visibility dan entitlement adalah dua keputusan berbeda')
        ->assertSee('name="required_entitlement_code"', false)
        ->assertSee('name="is_default"', false)
        ->assertSee('name="is_selectable"', false)
        ->assertSee('name="requires_entitlement"', false);
});

it('renders season loading empty and validation recovery states', function () {
    $this->get('/ui/member/season-selector-loading')
        ->assertOk()
        ->assertSee('aria-label="Memuat daftar season"', false)
        ->assertSee('aria-busy="true"', false);
    $this->get('/ui/member/season-selector-empty')
        ->assertOk()
        ->assertSee('Belum ada season tersedia');
    $this->get('/ui/admin/seasons-empty')
        ->assertOk()
        ->assertSee('Belum ada season');
    $this->get('/ui/admin/seasons/form-loading')
        ->assertOk()
        ->assertSee('aria-busy="true"', false)
        ->assertSee('Menyimpan');
    $this->get('/ui/admin/seasons/form-error')
        ->assertOk()
        ->assertSee('Kode season sudah digunakan.')
        ->assertSee('Tanggal berakhir harus setelah tanggal mulai.')
        ->assertSee('id="server-field-errors"', false)
        ->assertSee('"code":', false)
        ->assertSee('data-validation-summary', false);
});
