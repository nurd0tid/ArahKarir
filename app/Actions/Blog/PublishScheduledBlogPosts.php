<?php

namespace App\Actions\Blog;

use App\Enums\BlogPostStatus;
use App\Models\BlogPost;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class PublishScheduledBlogPosts
{
    public function execute(): int
    {
        $published = DB::transaction(fn (): int => BlogPost::query()
            ->where('status', BlogPostStatus::Scheduled->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->update(['status' => BlogPostStatus::Published->value, 'updated_at' => now()]));

        if ($published > 0) {
            Log::info('blog.scheduled_posts.published', ['count' => $published]);
        }

        return $published;
    }
}
