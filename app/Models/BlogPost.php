<?php

namespace App\Models;

use App\Enums\BlogPostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    protected $fillable = [
        'category_id', 'author_id', 'title', 'slug', 'excerpt', 'body', 'status', 'published_at',
        'is_featured', 'read_time_minutes', 'meta_title', 'meta_description', 'canonical_url',
        'og_title', 'og_description', 'og_image_url', 'robots', 'cover_provider', 'cover_public_id',
        'cover_width', 'cover_height',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $post): void {
            $post->public_id ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<BlogCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @param Builder<self> $query */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('status', BlogPostStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true));
    }

    protected function casts(): array
    {
        return [
            'status' => BlogPostStatus::class,
            'published_at' => 'immutable_datetime',
            'is_featured' => 'boolean',
            'read_time_minutes' => 'integer',
            'cover_width' => 'integer',
            'cover_height' => 'integer',
        ];
    }
}
