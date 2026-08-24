<?php

namespace App\Actions\Blog;

use App\Enums\BlogPostStatus;
use App\Models\BlogPost;
use App\Models\User;
use App\Support\Content\HtmlContentSanitizer;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class UpsertBlogPost
{
    public function __construct(private HtmlContentSanitizer $sanitizer) {}

    /** @param array<string, mixed> $data */
    public function execute(array $data, User $actor, ?BlogPost $post = null): BlogPost
    {
        $body = $this->sanitizer->sanitize((string) $data['body']);
        $status = BlogPostStatus::from((string) $data['status']);
        $publishedAt = $data['published_at'] ?? null;

        if ($status === BlogPostStatus::Published && $publishedAt === null) {
            $publishedAt = now();
        }

        if ($status === BlogPostStatus::Draft) {
            $publishedAt = null;
        }

        $payload = Arr::only($data, [
            'category_id', 'title', 'excerpt', 'is_featured', 'meta_title', 'meta_description',
            'canonical_url', 'og_title', 'og_description', 'og_image_url', 'robots', 'cover_provider',
            'cover_public_id', 'cover_width', 'cover_height',
        ]);
        $payload['slug'] = Str::slug((string) ($data['slug'] ?: $data['title']));
        $payload['body'] = $body;
        $payload['status'] = $status->value;
        $payload['published_at'] = $publishedAt;
        $payload['read_time_minutes'] = max(1, (int) ceil(str_word_count(strip_tags($body)) / 200));

        return DB::transaction(function () use ($payload, $actor, $post): BlogPost {
            $post ??= new BlogPost(['author_id' => $actor->getKey()]);
            $post->fill($payload);
            $post->save();

            return $post->refresh();
        });
    }
}
