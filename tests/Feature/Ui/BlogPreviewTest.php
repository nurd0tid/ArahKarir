<?php

it('renders production blog views with local-only preview data', function () {
    $this->get('/ui/blog')
        ->assertOk()
        ->assertSee('Wawasan untuk belajar dan melangkah')
        ->assertSee('Panduan belajar terarah #1')
        ->assertSee('aria-label="Pagination Navigation"', false);

    $this->get('/ui/blog/article')
        ->assertOk()
        ->assertSee('Mulai dari evaluasi')
        ->assertSee('Artikel terkait')
        ->assertSee('Tim Editorial ArahKarier');
});
