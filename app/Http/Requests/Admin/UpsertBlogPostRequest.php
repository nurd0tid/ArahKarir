<?php

namespace App\Http\Requests\Admin;

use App\Enums\BlogPostStatus;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use LogicException;

class UpsertBlogPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('blog.manage') === true;
    }

    public function actor(): User
    {
        $actor = $this->user();

        if (! $actor instanceof User) {
            throw new LogicException('An authenticated user is required to manage blog posts.');
        }

        return $actor;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $post = $this->route('post');
        $postId = $post instanceof BlogPost ? $post->getKey() : null;

        return [
            'category_id' => ['required', 'integer', Rule::exists('blog_categories', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('blog_posts', 'slug')->ignore($postId)],
            'excerpt' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string', 'min:20'],
            'status' => ['required', Rule::enum(BlogPostStatus::class)],
            'published_at' => [
                Rule::when(
                    $this->string('status')->toString() === BlogPostStatus::Scheduled->value,
                    ['required', 'date', 'after:now'],
                    ['nullable', 'date'],
                ),
            ],
            'is_featured' => ['sometimes', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'url:http,https', 'max:2000'],
            'og_title' => ['nullable', 'string', 'max:180'],
            'og_description' => ['nullable', 'string', 'max:320'],
            'og_image_url' => ['nullable', 'url:http,https', 'max:2000'],
            'robots' => ['required', Rule::in(['index,follow', 'noindex,follow', 'noindex,nofollow'])],
            'cover_provider' => ['nullable', Rule::in(['cloudinary'])],
            'cover_public_id' => ['nullable', 'string', 'max:500', 'required_with:cover_provider'],
            'cover_width' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'cover_height' => ['nullable', 'integer', 'min:1', 'max:20000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_featured' => $this->boolean('is_featured')]);
    }
}
