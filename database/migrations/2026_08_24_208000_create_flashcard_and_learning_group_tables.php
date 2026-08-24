<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flashcard_categories', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->string('name', 140);
            $table->string('slug', 160);
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->unique(['season_id', 'slug']);
            $table->index(['season_id', 'status', 'display_order']);
        });

        Schema::create('flashcard_decks', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('flashcard_categories')->cascadeOnDelete();
            $table->foreignId('required_feature_id')->nullable()->constrained('features')->restrictOnDelete();
            $table->string('title', 180);
            $table->text('summary');
            $table->string('status', 20)->default('draft');
            $table->boolean('is_free')->default(false);
            $table->unsignedInteger('free_preview_limit')->default(0);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestampTz('published_at')->nullable();
            $table->timestamps();
            $table->index(['season_id', 'category_id', 'status', 'display_order'], 'flashcard_decks_catalog_index');
            $table->index(['required_feature_id', 'status']);
        });

        Schema::create('flashcards', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('deck_id')->constrained('flashcard_decks')->cascadeOnDelete();
            $table->text('front_html');
            $table->text('back_html');
            $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->unsignedInteger('display_order')->default(0);
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->index(['deck_id', 'status', 'display_order']);
        });

        Schema::create('learning_groups', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->foreignId('required_feature_id')->nullable()->constrained('features')->restrictOnDelete();
            $table->string('provider', 20);
            $table->string('name', 160);
            $table->text('summary');
            $table->string('status', 20)->default('draft');
            $table->boolean('is_free')->default(false);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestampTz('published_at')->nullable();
            $table->timestamps();
            $table->index(['season_id', 'status', 'display_order']);
            $table->index(['required_feature_id', 'status']);
        });

        Schema::create('learning_group_secrets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_group_id')->unique()->constrained('learning_groups')->cascadeOnDelete();
            $table->text('invite_url_encrypted');
            $table->timestamps();
        });

        Schema::create('learning_group_join_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('learning_group_id')->constrained('learning_groups')->restrictOnDelete();
            $table->ulid('request_id');
            $table->timestampTz('joined_at');
            $table->timestamps();
            $table->index(['user_id', 'joined_at']);
            $table->index(['learning_group_id', 'joined_at']);
        });

        DB::statement("ALTER TABLE flashcard_categories ADD CONSTRAINT flashcard_categories_status_check CHECK (status IN ('draft','published','archived'))");
        DB::statement("ALTER TABLE flashcard_decks ADD CONSTRAINT flashcard_decks_status_check CHECK (status IN ('draft','published','archived'))");
        DB::statement('ALTER TABLE flashcard_decks ADD CONSTRAINT flashcard_decks_access_check CHECK (is_free = true OR required_feature_id IS NOT NULL)');
        DB::statement("ALTER TABLE flashcards ADD CONSTRAINT flashcards_status_check CHECK (status IN ('draft','published','archived'))");
        DB::statement("ALTER TABLE learning_groups ADD CONSTRAINT learning_groups_status_check CHECK (status IN ('draft','published','archived'))");
        DB::statement("ALTER TABLE learning_groups ADD CONSTRAINT learning_groups_provider_check CHECK (provider IN ('telegram','whatsapp','discord'))");
        DB::statement('ALTER TABLE learning_groups ADD CONSTRAINT learning_groups_access_check CHECK (is_free = true OR required_feature_id IS NOT NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_group_join_events');
        Schema::dropIfExists('learning_group_secrets');
        Schema::dropIfExists('learning_groups');
        Schema::dropIfExists('flashcards');
        Schema::dropIfExists('flashcard_decks');
        Schema::dropIfExists('flashcard_categories');
    }
};
