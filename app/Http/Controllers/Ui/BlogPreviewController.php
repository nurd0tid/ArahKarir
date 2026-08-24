<?php

namespace App\Http\Controllers\Ui;

use App\Enums\BlogPostStatus;
use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class BlogPreviewController extends Controller
{
    public function index(): View
    {
        $categories = $this->categories();
        $page = max(1, min(2, request()->integer('page', 1)));
        $posts = collect(range(1, $page === 1 ? 9 : 5))
            ->map(fn (int $number): BlogPost => $this->post($number + (($page - 1) * 9), $categories[$number % $categories->count()]));
        $paginator = new LengthAwarePaginator($posts, 14, 9, $page, [
            'path' => request()->url(),
            'query' => request()->query(),
        ]);

        return view('blog.index', [
            'posts' => $paginator,
            'categories' => $categories,
            'latest' => $posts->take(4),
            'filters' => request()->only(['q', 'category']),
        ]);
    }

    public function show(): View
    {
        $categories = $this->categories();
        $post = $this->post(1, $categories->firstOrFail());

        return view('blog.show', [
            'post' => $post,
            'related' => collect([
                $this->post(2, $categories[1]),
                $this->post(3, $categories[2]),
            ]),
        ]);
    }

    /** @return Collection<int, BlogCategory> */
    private function categories(): Collection
    {
        return collect([
            ['name' => 'Strategi Belajar', 'slug' => 'strategi-belajar', 'count' => 8],
            ['name' => 'Persiapan Karier', 'slug' => 'persiapan-karier', 'count' => 4],
            ['name' => 'Evaluasi Diri', 'slug' => 'evaluasi-diri', 'count' => 2],
        ])->map(fn (array $data, int $index): BlogCategory => (new BlogCategory)->forceFill([
            'id' => $index + 1,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'is_active' => true,
            'public_posts_count' => $data['count'],
        ]));
    }

    private function post(int $number, BlogCategory $category): BlogPost
    {
        $post = (new BlogPost)->forceFill([
            'id' => $number,
            'category_id' => $category->getKey(),
            'title' => "Panduan belajar terarah #{$number}",
            'slug' => "panduan-belajar-terarah-{$number}",
            'excerpt' => 'Kerangka praktis untuk meninjau progres, menentukan prioritas, dan menjaga ritme belajar yang realistis.',
            'body' => '<h2 id="evaluasi">Mulai dari evaluasi</h2><p>Tinjau progres secara berkala, lalu pilih satu prioritas yang dapat dikerjakan dengan konsisten.</p><blockquote>Keputusan belajar yang baik berangkat dari data dan refleksi.</blockquote><h2 id="langkah">Susun langkah berikutnya</h2><ul><li>Tentukan target terukur.</li><li>Catat hasil latihan.</li><li>Sesuaikan rencana.</li></ul>',
            'status' => BlogPostStatus::Published->value,
            'published_at' => Carbon::parse('2026-08-20 09:00:00')->subDays($number),
            'read_time_minutes' => 4,
            'robots' => 'index,follow',
            'updated_at' => Carbon::parse('2026-08-21 10:00:00')->subDays($number),
        ]);
        $post->setRelation('category', $category);
        $post->setRelation('author', (new User)->forceFill(['name' => 'Tim Editorial ArahKarier']));

        return $post;
    }
}
