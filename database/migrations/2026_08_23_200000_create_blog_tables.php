<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_categories', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->string('meta_title', 180)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('category_id')->constrained('blog_categories')->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->text('excerpt');
            $table->longText('body');
            $table->string('status', 20)->default('draft');
            $table->timestampTz('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('read_time_minutes')->default(1);
            $table->string('meta_title', 180)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->text('canonical_url')->nullable();
            $table->string('og_title', 180)->nullable();
            $table->string('og_description', 320)->nullable();
            $table->text('og_image_url')->nullable();
            $table->string('robots', 40)->default('index,follow');
            $table->string('cover_provider', 40)->nullable();
            $table->string('cover_public_id')->nullable();
            $table->unsignedInteger('cover_width')->nullable();
            $table->unsignedInteger('cover_height')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at', 'id'], 'blog_posts_public_listing_idx');
            $table->index(['category_id', 'status', 'published_at'], 'blog_posts_category_listing_idx');
            $table->index(['is_featured', 'status', 'published_at'], 'blog_posts_featured_idx');
        });

        DB::statement("ALTER TABLE blog_posts ADD CONSTRAINT blog_posts_status_check CHECK (status IN ('draft', 'scheduled', 'published', 'archived'))");
        DB::statement("ALTER TABLE blog_posts ADD CONSTRAINT blog_posts_robots_check CHECK (robots IN ('index,follow', 'noindex,follow', 'noindex,nofollow'))");
        DB::statement('ALTER TABLE blog_posts ADD CONSTRAINT blog_posts_read_time_check CHECK (read_time_minutes >= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
        Schema::dropIfExists('blog_categories');
    }
};
