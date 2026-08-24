<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestampTz('ranking_excluded_at')->nullable()->after('account_status');
            $table->string('ranking_exclusion_reason', 240)->nullable()->after('ranking_excluded_at');
        });

        Schema::create('ranking_seasons', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('season_id')->constrained('seasons')->restrictOnDelete();
            $table->string('name', 160);
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('status', 24)->default('draft');
            $table->string('formula_version', 40)->default('global_v1');
            $table->boolean('published')->default(false);
            $table->timestamps();
            $table->index(['status', 'published', 'starts_at', 'ends_at']);
        });

        Schema::create('ranking_season_exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ranking_season_id')->constrained('ranking_seasons')->cascadeOnDelete();
            $table->foreignId('exam_publication_id')->constrained('exam_publications')->restrictOnDelete();
            $table->decimal('weight', 8, 3)->default(1);
            $table->decimal('configured_min_score', 12, 3)->default(0);
            $table->decimal('configured_max_score', 12, 3)->default(100);
            $table->timestampTz('included_at');
            $table->unique(['ranking_season_id', 'exam_publication_id']);
        });

        Schema::create('leaderboard_entries', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('scope_type', 16);
            $table->unsignedBigInteger('scope_id');
            $table->foreignId('exam_publication_id')->nullable()->constrained('exam_publications')->cascadeOnDelete();
            $table->foreignId('ranking_season_id')->nullable()->constrained('ranking_seasons')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('counted_attempt_id')->nullable()->constrained('exam_attempts')->restrictOnDelete();
            $table->string('user_public_id_snapshot', 26);
            $table->string('display_name_snapshot', 120);
            $table->decimal('display_score', 16, 3);
            $table->decimal('normalized_score', 12, 3);
            $table->unsignedBigInteger('duration_ms')->default(0);
            $table->unsignedInteger('completed_exams')->default(1);
            $table->decimal('average_normalized_score', 12, 3);
            $table->decimal('rank_sort_key', 16, 3);
            $table->timestampTz('reached_at');
            $table->string('formula_version', 40);
            $table->ulid('generation_id');
            $table->timestamps();
            $table->unique(['scope_type', 'scope_id', 'user_id']);
            $table->index(['scope_type', 'scope_id', 'display_score', 'duration_ms'], 'leaderboard_scope_sort_idx');
            $table->index(['scope_type', 'scope_id', 'display_name_snapshot'], 'leaderboard_scope_search_idx');
        });

        DB::statement("ALTER TABLE ranking_seasons ADD CONSTRAINT ranking_seasons_status_check CHECK (status IN ('draft','active','closed','archived'))");
        DB::statement('ALTER TABLE ranking_seasons ADD CONSTRAINT ranking_seasons_time_check CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE ranking_season_exams ADD CONSTRAINT ranking_season_exams_weight_check CHECK (weight > 0 AND configured_max_score > configured_min_score)');
        DB::statement("ALTER TABLE leaderboard_entries ADD CONSTRAINT leaderboard_entries_scope_check CHECK ((scope_type = 'exam' AND exam_publication_id = scope_id AND ranking_season_id IS NULL AND counted_attempt_id IS NOT NULL) OR (scope_type = 'season' AND ranking_season_id = scope_id AND exam_publication_id IS NULL AND counted_attempt_id IS NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboard_entries');
        Schema::dropIfExists('ranking_season_exams');
        Schema::dropIfExists('ranking_seasons');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['ranking_excluded_at', 'ranking_exclusion_reason']);
        });
    }
};
