<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Blog\ArchiveBlogPost;
use App\Actions\Blog\UpsertBlogPost;
use App\Enums\BlogPostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertBlogPostRequest;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BlogPostController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'in:draft,scheduled,published,archived'],
        ]);
        $posts = BlogPost::query()->with(['category:id,name', 'author:id,name'])
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where('title', 'ILIKE', "%{$q}%"))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('updated_at')->paginate(20)->withQueryString();

        return view('admin.blog.index', compact('posts', 'filters'));
    }

    public function create(): View
    {
        return view('admin.blog.form', [
            'post' => new BlogPost(['status' => BlogPostStatus::Draft, 'robots' => 'index,follow']),
            'categories' => BlogCategory::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(UpsertBlogPostRequest $request, UpsertBlogPost $action): RedirectResponse
    {
        $post = $action->execute($request->validated(), $request->actor());

        return to_route('admin.blog.edit', $post)->with('success', 'Artikel berhasil dibuat.');
    }

    public function edit(BlogPost $post): View
    {
        return view('admin.blog.form', [
            'post' => $post,
            'categories' => BlogCategory::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(UpsertBlogPostRequest $request, BlogPost $post, UpsertBlogPost $action): RedirectResponse
    {
        $action->execute($request->validated(), $request->actor(), $post);

        return to_route('admin.blog.edit', $post)->with('success', 'Perubahan artikel tersimpan.');
    }

    public function destroy(BlogPost $post, ArchiveBlogPost $action): RedirectResponse
    {
        $action->execute($post);

        return to_route('admin.blog.index')->with('success', 'Artikel diarsipkan.');
    }
}
