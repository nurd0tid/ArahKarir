<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicBlogIndexRequest;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class PublicBlogController extends Controller
{
    public function index(PublicBlogIndexRequest $request): View
    {
        $filters = $request->validated();
        $query = BlogPost::query()->publiclyVisible()->with(['category:id,name,slug', 'author:id,name']);

        if (is_string($filters['q'] ?? null) && $filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';
            $query->where(fn (Builder $builder) => $builder
                ->where('title', 'ILIKE', $term)
                ->orWhere('excerpt', 'ILIKE', $term));
        }

        if (is_string($filters['category'] ?? null) && $filters['category'] !== '') {
            $query->whereHas('category', fn (Builder $builder) => $builder->where('slug', $filters['category']));
        }

        $posts = $query->orderByDesc('published_at')->orderByDesc('id')->paginate(9)->withQueryString();
        $categories = BlogCategory::query()->active()
            ->whereHas('publicPosts')
            ->withCount('publicPosts')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
        $latest = BlogPost::query()->publiclyVisible()->latest('published_at')->limit(4)->get(['title', 'slug', 'published_at']);

        return view('blog.index', compact('posts', 'categories', 'latest', 'filters'));
    }

    public function show(string $slug): View
    {
        $post = BlogPost::query()->publiclyVisible()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->where('slug', $slug)
            ->firstOrFail();
        $related = BlogPost::query()->publiclyVisible()
            ->where('category_id', $post->category_id)
            ->whereKeyNot($post->getKey())
            ->latest('published_at')
            ->limit(3)
            ->get(['title', 'slug', 'excerpt', 'published_at', 'read_time_minutes']);

        return view('blog.show', compact('post', 'related'));
    }
}
