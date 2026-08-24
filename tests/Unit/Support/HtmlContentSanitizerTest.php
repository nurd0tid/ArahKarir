<?php

use App\Support\Content\HtmlContentSanitizer;

it('removes executable and unsupported markup from article html', function () {
    $html = <<<'HTML'
<h2 id="arah-belajar" onclick="alert(1)">Arah belajar</h2>
<p>Konten <strong>aman</strong>.</p>
<script>alert('xss')</script>
<iframe src="https://evil.example"></iframe>
<a href="javascript:alert(1)">tautan buruk</a>
<a href="https://example.com/panduan">panduan</a>
HTML;

    $sanitized = (new HtmlContentSanitizer)->sanitize($html);

    expect($sanitized)
        ->toContain('<h2 id="arah-belajar">Arah belajar</h2>')
        ->toContain('<strong>aman</strong>')
        ->toContain('href="https://example.com/panduan"')
        ->not->toContain('<script')
        ->not->toContain('<iframe')
        ->not->toContain('onclick')
        ->not->toContain('javascript:');
});

it('returns trimmed stable html for empty or harmless content', function () {
    $sanitizer = new HtmlContentSanitizer;

    expect($sanitizer->sanitize('  <p>Paragraf.</p>  '))->toBe('<p>Paragraf.</p>')
        ->and($sanitizer->sanitize('<script>bad()</script>'))->toBe('');
});
