<?php

use App\Data\Exam\ExamCatalogCard;

test('exam catalog renders free entitled and locked states with public metadata only', function () {
    $response = $this->get('/ui/member/exams')->assertOk()
        ->assertSee('data-access-state="available_free"', false)
        ->assertSee('data-access-state="available_entitled"', false)
        ->assertSee('data-access-state="locked_subscription"', false)
        ->assertSee('Gratis')->assertSee('Termasuk paketmu')->assertSee('Perlu paket')
        ->assertSee('Beli paket')->assertSee('Pilih subtest');

    expect($response->getContent())->not->toContain('correct_answer')->not->toContain('answer_key')->not->toContain('Petunjuk umum tryout');
});

test('locked catalog dto has no instruction question or entitlement key fields', function () {
    $card = new ExamCatalogCard('01K3M9T7QK0000000000000902', 'Tryout Premium', 'Ringkasan publik', 'Tahap 1', 'tryout', 'locked_subscription', 'Perlu paket', 'Beli paket', '/member/packages', 4, 40, 3, 'Attempt pertama', ['Verbal']);
    $json = json_encode($card->toSafeArray(), JSON_THROW_ON_ERROR);

    expect($json)->toContain('locked_subscription')->not->toContain('instruction')->not->toContain('question')->not->toContain('feature_key')->not->toContain('answer');
});

test('subtest picker exposes count duration navigation and two-step versioned instructions', function () {
    $response = $this->get('/ui/member/exams/detail')->assertOk()
        ->assertSee('data-subtest-picker', false)
        ->assertSee('data-navigation-mode="sequential_answer_required"', false)
        ->assertSee('data-navigation-mode="sequential_no_backtrack"', false)
        ->assertSee('data-instruction-version=', false)
        ->assertSee('Petunjuk umum tryout')
        ->assertSee('Petunjuk Verbal')
        ->assertSee('Baca petunjuk & mulai', false)
        ->assertSee('Mulai subtest');

    expect($response->getContent())->not->toContain('correct_answer')->not->toContain('answer_key');
});

test('exam catalog provides loading empty and safe error states', function (string $path, string $copy) {
    $this->get($path)->assertOk()->assertSee($copy);
})->with([
    'loading' => ['/ui/member/exams-loading', 'Memuat tryout 1'],
    'empty' => ['/ui/member/exams-empty', 'Belum ada tryout'],
    'error' => ['/ui/member/exams-error', 'Katalog tryout belum dapat dimuat'],
]);

test('exam member routes are protected from anonymous access', function () {
    $this->get('/member/exams')->assertRedirect('/login');
    $this->get('/member/exams/01K3M9T7QK0000000000000901')->assertRedirect('/login');
});
