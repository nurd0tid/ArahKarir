<?php

use App\Actions\Blog\PublishScheduledBlogPosts;
use App\Enums\BlogPostStatus;
use App\Enums\RoleName;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Database\Seeders\AuthDemoSeeder;
use Database\Seeders\BlogDemoSeeder;
use Database\Seeders\RbacSeeder;

function blogDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (blogDatabaseTestsEnabled()) {
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(RbacSeeder::class);
    }
});

function createPublishedBlogPost(BlogCategory $category, User $author, array $overrides = []): BlogPost
{
    return BlogPost::query()->create(array_merge([
        'category_id' => $category->getKey(),
        'author_id' => $author->getKey(),
        'title' => fake()->unique()->sentence(5),
        'slug' => fake()->unique()->slug(),
        'excerpt' => fake()->sentence(12),
        'body' => '<p>Konten artikel yang cukup panjang untuk dibaca dan diuji.</p>',
        'status' => BlogPostStatus::Published->value,
        'published_at' => now()->subHour(),
        'is_featured' => false,
        'read_time_minutes' => 2,
        'robots' => 'index,follow',
    ], $overrides));
}

it('lists only publicly visible posts and protects draft details', function () {
    $author = User::factory()->create();
    $active = BlogCategory::query()->create(['name' => 'Aktif', 'slug' => 'aktif', 'is_active' => true]);
    $inactive = BlogCategory::query()->create(['name' => 'Nonaktif', 'slug' => 'nonaktif', 'is_active' => false]);
    $published = createPublishedBlogPost($active, $author, ['title' => 'Artikel publik', 'slug' => 'artikel-publik']);
    createPublishedBlogPost($inactive, $author, ['title' => 'Kategori nonaktif', 'slug' => 'kategori-nonaktif']);
    createPublishedBlogPost($active, $author, ['title' => 'Artikel draft', 'slug' => 'artikel-draft', 'status' => BlogPostStatus::Draft->value, 'published_at' => null]);
    createPublishedBlogPost($active, $author, ['title' => 'Artikel masa depan', 'slug' => 'artikel-masa-depan', 'status' => BlogPostStatus::Scheduled->value, 'published_at' => now()->addDay()]);

    $this->get('/blog')
        ->assertOk()
        ->assertSee('Artikel publik')
        ->assertDontSee('Kategori nonaktif')
        ->assertDontSee('Artikel draft')
        ->assertDontSee('Artikel masa depan');
    $this->get(route('blog.show', $published->slug))->assertOk();
    $this->get('/blog/artikel-draft')->assertNotFound();
})->skip(fn (): bool => ! blogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('supports category filters, case-insensitive search, and numbered pagination', function () {
    $author = User::factory()->create();
    $strategy = BlogCategory::query()->create(['name' => 'Strategi', 'slug' => 'strategi', 'is_active' => true]);
    $career = BlogCategory::query()->create(['name' => 'Karier', 'slug' => 'karier', 'is_active' => true]);

    foreach (range(1, 11) as $number) {
        createPublishedBlogPost($strategy, $author, [
            'title' => "Target Ritme {$number}",
            'slug' => "target-ritme-{$number}",
            'published_at' => now()->subMinutes($number),
        ]);
    }
    createPublishedBlogPost($career, $author, ['title' => 'Target kategori lain', 'slug' => 'target-kategori-lain']);

    $this->get('/blog?category=strategi&q=target&page=2')
        ->assertOk()
        ->assertSee('Target Ritme 10')
        ->assertDontSee('Target kategori lain')
        ->assertSee('aria-label="Pagination Navigation"', false)
        ->assertSee('page=1', false);

    $injection = $this->get('/blog?q='.rawurlencode("' OR 1=1 --"))->assertOk();
    expect($injection->viewData('posts')->total())->toBe(0);
})->skip(fn (): bool => ! blogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('enforces blog manage permission and persists sanitized scheduled content', function () {
    $category = BlogCategory::query()->create(['name' => 'Belajar', 'slug' => 'belajar', 'is_active' => true]);
    $member = User::factory()->create(['email' => 'member@example.test']);
    $admin = User::factory()->create(['email' => 'admin@example.test']);
    $member->assignRole(RoleName::Member->value);
    $admin->assignRole(RoleName::Admin->value);

    $this->actingAs($member)->get(route('admin.blog.index'))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.blog.store'), [
        'category_id' => $category->getKey(),
        'title' => 'Artikel Terjadwal',
        'slug' => 'artikel-terjadwal',
        'excerpt' => 'Ringkasan artikel terjadwal yang memenuhi validasi.',
        'body' => '<p>Konten aman dan cukup panjang.</p><script>alert(1)</script>',
        'status' => BlogPostStatus::Scheduled->value,
        'published_at' => now()->addHour()->format('Y-m-d H:i:s'),
        'robots' => 'index,follow',
    ])->assertRedirect();

    $post = BlogPost::query()->where('slug', 'artikel-terjadwal')->firstOrFail();
    expect($post->status)->toBe(BlogPostStatus::Scheduled)
        ->and($post->body)->not->toContain('<script');
})->skip(fn (): bool => ! blogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('publishes due scheduled posts idempotently', function () {
    $author = User::factory()->create();
    $category = BlogCategory::query()->create(['name' => 'Belajar', 'slug' => 'belajar', 'is_active' => true]);
    $due = createPublishedBlogPost($category, $author, [
        'status' => BlogPostStatus::Scheduled->value,
        'published_at' => now()->subMinute(),
    ]);
    createPublishedBlogPost($category, $author, [
        'status' => BlogPostStatus::Scheduled->value,
        'published_at' => now()->addHour(),
    ]);

    $action = app(PublishScheduledBlogPosts::class);

    expect($action->execute())->toBe(1)
        ->and($action->execute())->toBe(0)
        ->and($due->refresh()->status)->toBe(BlogPostStatus::Published);
})->skip(fn (): bool => ! blogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('seeds enough illustrated posts for a real second page and article cover OG metadata', function () {
    config()->set('demo.seed_enabled', true);
    config()->set('demo.password', 'DemoAmanSekali#123');
    $this->seed(AuthDemoSeeder::class);
    $this->seed(BlogDemoSeeder::class);
    $this->seed(BlogDemoSeeder::class);

    expect(BlogPost::query()->count())->toBe(12)
        ->and(BlogPost::query()->whereNotNull('og_image_url')->count())->toBe(12);

    $this->get('/blog')->assertOk()->assertSee('page=2', false);
    $post = BlogPost::query()->where('slug', 'cara-membaca-hasil-tryout')->firstOrFail();
    $this->get(route('blog.show', $post->slug))->assertOk()
        ->assertSee('<meta property="og:image" content="'.$post->og_image_url.'">', false)
        ->assertSee($post->og_image_url, false);
})->skip(fn (): bool => ! blogDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
