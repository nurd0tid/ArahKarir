<?php

test('performance preview renders stage and exam kind filters with accessible chart fallbacks', function () {
    $this->get('/ui/member/performance?stage=tahap-2&kind=booster')->assertOk()
        ->assertSee('data-performance-analytics', false)
        ->assertSee('Tahap 2')
        ->assertSee('Booster')
        ->assertSee('Skor vs rata-rata')
        ->assertSee('Durasi vs rata-rata')
        ->assertSee('Ringkasan data grafik')
        ->assertSee('aria-label="Grafik skor member dan rata-rata peserta"', false)
        ->assertSee('aria-label="Grafik durasi member dan rata-rata peserta"', false);
});

test('performance filters preserve a clean member endpoint and reject invalid kind safely', function () {
    $this->get('/ui/member/performance?kind=unknown')->assertOk()->assertSee('Tryout');
    $this->get('/member/performance?stage=tahap-1&kind=tryout')->assertRedirect('/login');
});

test('performance charts clean up old canvas instances and avoid asynchronous animation races', function () {
    $script = file_get_contents(resource_path('js/app.js'));
    $component = str($script)->after('window.performanceCharts')->before('window.examAttempt')->toString();

    expect($component)
        ->toContain('animation: false')
        ->toContain('this.destroy()')
        ->toContain('chart.stop()')
        ->toContain('Chart.getChart(canvas)?.destroy()');
});
