<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertBlogCategoryRequest;
use App\Models\BlogCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BlogCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.blog.categories.index', [
            'categories' => BlogCategory::query()->withCount('posts')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.blog.categories.form', [
            'category' => new BlogCategory(['is_active' => true]),
        ]);
    }

    public function store(UpsertBlogCategoryRequest $request): RedirectResponse
    {
        $category = $this->persist($request->validated());

        return to_route('admin.blog.categories.edit', $category)->with('success', 'Kategori berhasil dibuat.');
    }

    public function edit(BlogCategory $category): View
    {
        return view('admin.blog.categories.form', compact('category'));
    }

    public function update(UpsertBlogCategoryRequest $request, BlogCategory $category): RedirectResponse
    {
        $this->persist($request->validated(), $category);

        return to_route('admin.blog.categories.edit', $category)->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(BlogCategory $category): RedirectResponse
    {
        $category->update(['is_active' => false]);

        return to_route('admin.blog.categories.index')->with('success', 'Kategori dinonaktifkan; artikel tetap tersimpan.');
    }

    /** @param array<string, mixed> $data */
    private function persist(array $data, ?BlogCategory $category = null): BlogCategory
    {
        return DB::transaction(function () use ($data, $category): BlogCategory {
            $category ??= new BlogCategory;
            $category->fill($data);
            $category->slug = Str::slug((string) ($data['slug'] ?: $data['name']));
            $category->save();

            return $category->refresh();
        });
    }
}
