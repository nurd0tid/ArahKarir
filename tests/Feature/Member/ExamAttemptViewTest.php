<?php

test('verbal exam preview renders distraction free shell timer navigator save and responsive actions', function () {
    $response = $this->get('/ui/member/exam-attempts/verbal')->assertOk()
        ->assertSee('data-attempt-shell', false)
        ->assertSee('data-exam-meta', false)
        ->assertSee('data-mobile-timer', false)
        ->assertSee('data-question-card', false)
        ->assertSee('data-question-navigator', false)
        ->assertSee('data-save-state', false)
        ->assertSee('data-exam-actions', false)
        ->assertSee('grid-cols-4', false)
        ->assertSee('min-w-0', false)
        ->assertSee('Mode ujian')
        ->assertSee('Daftar soal')
        ->assertSee('Selanjutnya');

    expect($response->getContent())->not->toContain('member-navigation')->not->toContain('correct_answer')->not->toContain('answer_key')->not->toContain('explanation_html');
});

test('numerical exam provides decimal keyboard and enter save before navigation contract', function () {
    $this->get('/ui/member/exam-attempts/numerical')->assertOk()
        ->assertSee('inputmode="decimal"', false)
        ->assertSee('@keydown.enter.prevent="saveAndNext()"', false)
        ->assertSee('berpindah hanya setelah server mengonfirmasi');

    $script = file_get_contents(resource_path('js/app.js'));
    $method = str($script)->after('async saveAndNext()')->before('async previous()')->toString();
    expect($method)->toContain('await this.saveCurrent()')->toContain('await this.moveTo(next)');
});

test('visual attempt renders an accessible animated svg figure without an answer key', function () {
    $response = $this->get('/ui/member/exam-attempts/visual')->assertOk()
        ->assertSee('data-question-figure', false)
        ->assertSee('shape_sequence')
        ->assertSee('motion-safe:group-hover:scale-[1.03]', false)
        ->assertSee('Urutan lingkaran, persegi, lingkaran, lalu tanda tanya');

    expect($response->getContent())
        ->not->toContain('correct_answer')
        ->not->toContain('answer_key')
        ->not->toContain('explanation_html');
});

test('active attempt applies scoped copy deterrence and preserves the no print contract', function () {
    $this->get('/ui/member/exam-attempts/verbal')->assertOk()
        ->assertSee('data-exam-protected', false)
        ->assertSee('data-attempt-watermark', false);

    $script = file_get_contents(resource_path('js/app.js'));
    $styles = file_get_contents(resource_path('css/app.css'));

    expect($script)
        ->toContain("addEventListener('copy'")
        ->toContain("addEventListener('contextmenu'")
        ->toContain("addEventListener('dragstart'")
        ->and($styles)
        ->toContain('[data-exam-protected]')
        ->toContain('@media print');
});

test('exam bootstrap has layout matched skeleton and explicit retry error state', function () {
    $this->get('/ui/member/exam-attempts/loading')->assertOk()->assertSee('data-exam-skeleton', false)->assertSee('aria-busy="true"', false);
    $this->get('/ui/member/exam-attempts/error')->assertOk()->assertSee('data-exam-error', false)->assertSee('Attempt belum dapat dimuat')->assertSee('Coba lagi');
});

test('attempt member routes reject anonymous start and recovery access', function () {
    $this->post('/member/exams/01K3M9T7QK0000000000000901/attempts', ['subtest_id' => '01K3M9T7QK0000000000000911'])->assertRedirect('/login');
    $this->get('/member/exam-attempts/01K3M9T7QK0000000000000939')->assertRedirect('/login');
});

test('question report modal is minimal keeps timer context and has no protected answer data', function () {
    $response = $this->get('/ui/member/exam-attempts/verbal')->assertOk()
        ->assertSee('data-question-report-modal', false)
        ->assertSee('Laporkan Soal')
        ->assertSee('Mengapa kamu melaporkan soal ini?')
        ->assertSee('minlength="10"', false)
        ->assertSee('maxlength="1000"', false)
        ->assertSee('Timer tetap berjalan')
        ->assertSee('Kirim Laporan');

    expect($response->getContent())->not->toContain('question_version_id')->not->toContain('correct_answer')->not->toContain('answer_key');
});

test('early finish is a separate destructive action with answered total and explicit confirmation', function () {
    $this->get('/ui/member/exam-attempts/verbal')->assertOk()
        ->assertSee('data-finish-subtest-modal', false)
        ->assertSee('Akhiri Subtest')
        ->assertSee('Tindakan ini berbeda dari tombol Selanjutnya')
        ->assertSee('soal telah dijawab')
        ->assertSee('Masih ada soal yang belum dijawab')
        ->assertSee('Ya, Akhiri');

    $script = file_get_contents(resource_path('js/app.js'));
    expect($script)->toContain('async finishSubtest()')
        ->toContain("method: 'POST'")
        ->toContain('async startNextSubtest()')
        ->toContain('Subtest berhasil difinalisasi.');
});

test('subtest completion screen has next flow and a result policy fallback', function () {
    $this->get('/ui/member/exam-attempts/verbal')->assertOk()
        ->assertSee('data-subtest-completion', false)
        ->assertSee('data-result-hidden', false)
        ->assertSee('Progres subtest')
        ->assertSee('Mulai ')
        ->assertSee('Kembali ke daftar');
});
