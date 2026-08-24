<?php

namespace App\Actions\Blog;

use App\Enums\BlogPostStatus;
use App\Models\BlogPost;
use Illuminate\Support\Facades\DB;

final class ArchiveBlogPost
{
    public function execute(BlogPost $post): void
    {
        DB::transaction(function () use ($post): void {
            $post->forceFill(['status' => BlogPostStatus::Archived->value])->save();
        });
    }
}
