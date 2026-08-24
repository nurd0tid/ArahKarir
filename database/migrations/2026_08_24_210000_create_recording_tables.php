<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_lessons', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->foreignId('stage_id')->constrained('stages')->cascadeOnDelete();
            $table->foreignId('live_class_id')->nullable()->constrained('live_classes')->nullOnDelete();
            $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->foreignId('required_feature_id')->nullable()->constrained('features')->restrictOnDelete();
            $table->string('title', 180);
            $table->text('description');
            $table->string('provider', 20);
            $table->string('provider_asset_id', 255);
            $table->string('visibility', 20)->default('protected');
            $table->string('status', 20)->default('processing');
            $table->boolean('is_free')->default(false);
            $table->boolean('progress_enabled')->default(true);
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->foreign(['stage_id', 'season_id'], 'video_lessons_stage_season_fk')->references(['id', 'season_id'])->on('stages')->cascadeOnDelete();
            $table->index(['season_id', 'stage_id', 'status', 'published_at'], 'video_lessons_catalog_index');
            $table->index(['live_class_id', 'status']);
            $table->index(['required_feature_id', 'status']);
        });

        Schema::create('video_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('video_lesson_id')->constrained('video_lessons')->cascadeOnDelete();
            $table->unsignedInteger('last_position_seconds')->default(0);
            $table->unsignedInteger('watched_seconds')->default(0);
            $table->timestampTz('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'video_lesson_id']);
            $table->index(['user_id', 'updated_at']);
        });

        DB::statement("ALTER TABLE video_lessons ADD CONSTRAINT video_lessons_provider_check CHECK (provider IN ('youtube','cloudinary'))");
        DB::statement("ALTER TABLE video_lessons ADD CONSTRAINT video_lessons_visibility_check CHECK (visibility IN ('public','protected'))");
        DB::statement("ALTER TABLE video_lessons ADD CONSTRAINT video_lessons_status_check CHECK (status IN ('processing','published','failed','archived'))");
        DB::statement('ALTER TABLE video_lessons ADD CONSTRAINT video_lessons_access_check CHECK (is_free = true OR required_feature_id IS NOT NULL)');
        DB::statement("ALTER TABLE video_lessons ADD CONSTRAINT video_lessons_provider_asset_check CHECK ((provider = 'youtube' AND media_asset_id IS NULL) OR (provider = 'cloudinary' AND media_asset_id IS NOT NULL))");
        DB::statement('ALTER TABLE video_progress ADD CONSTRAINT video_progress_values_check CHECK (last_position_seconds >= 0 AND watched_seconds >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('video_progress');
        Schema::dropIfExists('video_lessons');
    }
};
