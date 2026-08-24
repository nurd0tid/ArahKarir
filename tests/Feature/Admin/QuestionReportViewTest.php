<?php

test('question report queue renders filters pagination safe identity and exact version context', function () {
    $this->get('/ui/admin/question-reports')->assertOk()
        ->assertSee('data-report-filters', false)
        ->assertSee('data-report-queue', false)
        ->assertSee('Question Reports')
        ->assertSee('exact attempt item')
        ->assertSee('v2')
        ->assertSee('Tinjau detail');
});

test('question report detail renders member reason as text and permission separated answer key', function () {
    $full = $this->get('/ui/admin/question-reports/detail')->assertOk()
        ->assertSee('data-question-snapshot', false)->assertSee('data-answer-key-panel', false)
        ->assertSee('Rendered question snapshot')->assertSee('&quot;option_key&quot;: &quot;A&quot;', false);
    expect($full->getContent())->not->toContain('<script>');

    $safe = $this->get('/ui/admin/question-reports/detail-support-safe')->assertOk()->assertSee('Tidak ditampilkan')->assertSee('questions.answer_key.read');
    expect($safe->getContent())->not->toContain('&quot;option_key&quot;');
});

test('actual admin question report routes are protected from anonymous users', function () {
    $this->get('/admin/question-reports')->assertRedirect('/login');
    $this->get('/admin/question-reports/01K3M9T7QK0000000000001301')->assertRedirect('/login');
});
