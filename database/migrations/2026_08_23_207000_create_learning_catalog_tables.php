<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stages', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->string('slug', 140);
            $table->text('intro')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->string('status', 20)->default('draft');
            $table->jsonb('metadata')->default(DB::raw("'{}'::jsonb"));
            $table->timestamps();
            $table->unique(['season_id', 'code']);
            $table->unique(['season_id', 'slug']);
            $table->unique(['id', 'season_id']);
            $table->index(['season_id', 'status', 'display_order']);
        });

        Schema::create('learning_resources', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->foreignId('stage_id')->constrained('stages')->cascadeOnDelete();
            $table->foreignId('required_feature_id')->nullable()->constrained('features')->restrictOnDelete();
            $table->string('resource_type', 30);
            $table->string('title', 180);
            $table->text('summary');
            $table->string('status', 20)->default('draft');
            $table->boolean('is_free')->default(false);
            $table->jsonb('public_metadata')->default(DB::raw("'{}'::jsonb"));
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->foreign(['stage_id', 'season_id'], 'learning_resources_stage_season_fk')->references(['id', 'season_id'])->on('stages')->cascadeOnDelete();
            $table->unique(['stage_id', 'resource_type']);
            $table->index(['season_id', 'stage_id', 'status', 'display_order'], 'learning_resources_catalog_index');
            $table->index(['required_feature_id', 'status']);
        });

        DB::statement("ALTER TABLE stages ADD CONSTRAINT stages_status_check CHECK (status IN ('draft','active','archived'))");
        DB::statement("ALTER TABLE learning_resources ADD CONSTRAINT learning_resources_type_check CHECK (resource_type IN ('tryout','booster','live_class','recording','material'))");
        DB::statement("ALTER TABLE learning_resources ADD CONSTRAINT learning_resources_status_check CHECK (status IN ('draft','upcoming','published','archived'))");
        DB::statement('ALTER TABLE learning_resources ADD CONSTRAINT learning_resources_access_check CHECK (is_free = true OR required_feature_id IS NOT NULL)');
        DB::statement("ALTER TABLE learning_resources ADD CONSTRAINT learning_resources_publish_check CHECK (status NOT IN ('published','upcoming') OR published_at IS NOT NULL)");
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_resources');
        Schema::dropIfExists('stages');
    }
};
