<?php

use App\Enums\BlogPostStatus;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

function blogViewCategory(): BlogCategory
{
    return (new BlogCategory)->forceFill([
        'id' => 1,
        'name' => 'Strategi Belajar',
        'slug' => 'strategi-belajar',
        'is_active' => true,
        'public_posts_count' => 10,
    ]);
}

function blogViewPost(BlogCategory $category): BlogPost
{
    $post = (new BlogPost)->forceFill([
        'id' => 21,
        'category_id' => 1,
        'title' => 'Menyusun ritme belajar yang terukur',
        'slug' => 'ritme-belajar-terukur',
        'excerpt' => 'Langkah praktis menyusun ritme belajar berdasarkan evaluasi berkala.',
        'body' => '<h2 id="mulai">Mulai dari evaluasi</h2><p>Gunakan data dengan bijak.</p>',
        'status' => BlogPostStatus::Published->value,
        'published_at' => Carbon::parse('2026-08-20 09:00:00'),
        'read_time_minutes' => 4,
        'robots' => 'index,follow',
        'updated_at' => Carbon::parse('2026-08-21 10:00:00'),
    ]);
    $post->setRelation('category', $category);
    $post->setRelation('author', (new User)->forceFill(['name' => 'Tim Editorial ArahKarier']));

    return $post;
}

it('renders SSR blog listing with filters, empty state contract, and numbered pagination', function () {
    $category = blogViewCategory();
    $post = blogViewPost($category);
    $posts = new LengthAwarePaginator([$post], 10, 9, 2, ['path' => route('blog.index')]);

    $view = $this->view('blog.index', [
        'posts' => $posts,
        'categories' => Collection::make([$category]),
        'latest' => Collection::make([$post]),
        'filters' => ['category' => 'strategi-belajar'],
    ]);

    $view
        ->assertSee('Wawasan untuk belajar dan melangkah')
        ->assertSee('Menyusun ritme belajar yang terukur')
        ->assertSee('Cari artikel')
        ->assertSee('Kategori')
        ->assertSee('aria-label="Pagination Navigation"', false)
        ->assertSee('?page=1', false)
        ->assertSee('<link rel="canonical" href="'.url('/blog').'?category=strategi-belajar&amp;page=2">', false)
        ->assertSee('<meta name="robots" content="index,follow">', false);
});

it('renders the blog empty and search noindex states without client-side content dependency', function () {
    $posts = new LengthAwarePaginator([], 0, 9, 1, ['path' => route('blog.index')]);

    $view = $this->view('blog.index', [
        'posts' => $posts,
        'categories' => collect(),
        'latest' => collect(),
        'filters' => ['q' => 'tidak ditemukan'],
    ]);

    $view
        ->assertSee('Artikel tidak ditemukan')
        ->assertSee('Hapus filter')
        ->assertSee('<meta name="robots" content="noindex,follow">', false);
});

it('renders article SEO and safely encoded structured data from the server', function () {
    $category = blogViewCategory();
    $post = blogViewPost($category);
    $post->title = 'Judul </script><script>alert(1)</script>';

    $view = $this->view('blog.show', [
        'post' => $post,
        'related' => collect(),
    ]);
    $html = (string) $view;

    $view
        ->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('<script type="application/ld+json">', false)
        ->assertSee('Mulai dari evaluasi')
        ->assertSee('Tim Editorial ArahKarier');

    expect($html)
        ->toContain('Judul &lt;/script&gt;&lt;script&gt;alert(1)&lt;/script&gt;')
        ->toContain('Judul \\u003C/script\\u003E\\u003Cscript\\u003Ealert(1)\\u003C/script\\u003E')
        ->not->toContain('Judul </script><script>alert(1)</script>');
});

it('serves a dynamic robots policy with the configured sitemap URL', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSeeText('Disallow: /admin')
        ->assertSeeText('Disallow: /member')
        ->assertSeeText('Sitemap: '.url('/sitemap.xml'));
});
