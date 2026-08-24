<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sets', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('season_id')->constrained('seasons')->restrictOnDelete();
            $table->foreignId('stage_id')->constrained('stages')->restrictOnDelete();
            $table->foreignId('required_feature_id')->nullable()->constrained('features')->restrictOnDelete();
            $table->string('code', 80);
            $table->string('title', 180);
            $table->string('slug', 190);
            $table->text('summary')->nullable();
            $table->string('exam_kind', 20)->default('tryout');
            $table->string('access_mode', 20)->default('entitled');
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('duration_seconds');
            $table->timestampTz('available_from')->nullable();
            $table->timestampTz('available_until')->nullable();
            $table->unsignedSmallInteger('max_attempts')->nullable();
            $table->string('ranking_attempt_policy', 24)->default('none');
            $table->string('result_visibility', 24)->default('after_exam');
            $table->string('review_visibility', 24)->default('never');
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('shuffle_options')->default(false);
            $table->boolean('ranking_eligible')->default(false);
            $table->string('scoring_version', 40)->default('v1');
            $table->unsignedInteger('current_revision')->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['season_id', 'code']);
            $table->unique(['season_id', 'slug']);
            $table->index(['season_id', 'stage_id', 'status']);
        });

        Schema::create('exam_subtests', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('exam_set_id')->constrained('exam_sets')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('question_categories')->restrictOnDelete();
            $table->string('code', 80);
            $table->string('title', 160);
            $table->unsignedInteger('display_order');
            $table->unsignedInteger('duration_seconds');
            $table->string('navigation_mode', 40)->default('free');
            $table->unsignedSmallInteger('question_limit');
            $table->boolean('is_required')->default(true);
            $table->timestamps();
            $table->unique(['exam_set_id', 'code']);
            $table->unique(['exam_set_id', 'display_order']);
            $table->index(['exam_set_id', 'category_id']);
        });

        Schema::create('exam_instruction_versions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('exam_set_id')->constrained('exam_sets')->cascadeOnDelete();
            $table->foreignId('subtest_id')->nullable()->constrained('exam_subtests')->cascadeOnDelete();
            $table->string('context', 20);
            $table->unsignedInteger('version_no');
            $table->text('content_html');
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('locked_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['subtest_id', 'version_no']);
            $table->index(['exam_set_id', 'context', 'published_at']);
        });
        DB::statement('CREATE UNIQUE INDEX exam_general_instruction_version_unique ON exam_instruction_versions (exam_set_id, version_no) WHERE subtest_id IS NULL');

        Schema::create('exam_set_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_set_id')->constrained('exam_sets')->cascadeOnDelete();
            $table->foreignId('subtest_id')->constrained('exam_subtests')->cascadeOnDelete();
            $table->foreignId('question_version_id')->constrained('question_versions')->restrictOnDelete();
            $table->unsignedInteger('base_order');
            $table->decimal('points_correct', 8, 3)->default(1);
            $table->decimal('points_wrong', 8, 3)->default(0);
            $table->decimal('points_unanswered', 8, 3)->default(0);
            $table->timestamps();
            $table->unique(['exam_set_id', 'question_version_id']);
            $table->unique(['subtest_id', 'base_order']);
        });

        Schema::create('exam_publications', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('exam_set_id')->constrained('exam_sets')->restrictOnDelete();
            $table->foreignId('season_id')->constrained('seasons')->restrictOnDelete();
            $table->foreignId('stage_id')->constrained('stages')->restrictOnDelete();
            $table->foreignId('required_feature_id')->nullable()->constrained('features')->restrictOnDelete();
            $table->unsignedInteger('revision_no');
            $table->string('code', 80);
            $table->string('title', 180);
            $table->string('slug', 190);
            $table->text('summary')->nullable();
            $table->string('exam_kind', 20);
            $table->string('access_mode', 20);
            $table->unsignedInteger('duration_seconds');
            $table->timestampTz('available_from')->nullable();
            $table->timestampTz('available_until')->nullable();
            $table->unsignedSmallInteger('max_attempts')->nullable();
            $table->string('ranking_attempt_policy', 24);
            $table->string('result_visibility', 24);
            $table->string('review_visibility', 24);
            $table->boolean('shuffle_questions');
            $table->boolean('shuffle_options');
            $table->boolean('ranking_eligible');
            $table->string('scoring_version', 40);
            $table->jsonb('configuration_snapshot');
            $table->foreignId('general_instruction_version_id')->constrained('exam_instruction_versions')->restrictOnDelete();
            $table->foreignId('published_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('published_at');
            $table->timestamps();
            $table->unique(['exam_set_id', 'revision_no']);
            $table->index(['season_id', 'stage_id', 'published_at']);
        });

        Schema::create('exam_publication_subtests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_publication_id')->constrained('exam_publications')->cascadeOnDelete();
            $table->foreignId('source_subtest_id')->constrained('exam_subtests')->restrictOnDelete();
            $table->foreignId('instruction_version_id')->constrained('exam_instruction_versions')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('question_categories')->restrictOnDelete();
            $table->string('code', 80);
            $table->string('title', 160);
            $table->unsignedInteger('display_order');
            $table->unsignedInteger('duration_seconds');
            $table->string('navigation_mode', 40);
            $table->unsignedSmallInteger('question_limit');
            $table->boolean('is_required');
            $table->timestamps();
            $table->unique(['exam_publication_id', 'source_subtest_id']);
            $table->unique(['exam_publication_id', 'display_order']);
        });

        Schema::create('exam_publication_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_subtest_id')->constrained('exam_publication_subtests')->cascadeOnDelete();
            $table->foreignId('question_version_id')->constrained('question_versions')->restrictOnDelete();
            $table->unsignedInteger('base_order');
            $table->decimal('points_correct', 8, 3);
            $table->decimal('points_wrong', 8, 3);
            $table->decimal('points_unanswered', 8, 3);
            $table->timestamps();
            $table->unique(['publication_subtest_id', 'base_order']);
            $table->unique(['publication_subtest_id', 'question_version_id']);
        });

        Schema::create('exam_audit_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('exam_set_id')->constrained('exam_sets')->restrictOnDelete();
            $table->foreignId('exam_publication_id')->nullable()->constrained('exam_publications')->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->ulid('request_id')->nullable();
            $table->jsonb('safe_metadata')->nullable();
            $table->timestampTz('created_at');
            $table->index(['exam_set_id', 'created_at']);
        });

        DB::statement("ALTER TABLE exam_sets ADD CONSTRAINT exam_sets_kind_check CHECK (exam_kind IN ('tryout','booster'))");
        DB::statement("ALTER TABLE exam_sets ADD CONSTRAINT exam_sets_access_check CHECK (access_mode IN ('free','entitled'))");
        DB::statement("ALTER TABLE exam_sets ADD CONSTRAINT exam_sets_status_check CHECK (status IN ('draft','published','archived'))");
        DB::statement("ALTER TABLE exam_sets ADD CONSTRAINT exam_sets_ranking_policy_check CHECK (ranking_attempt_policy IN ('first_valid','best_valid','latest_valid','none'))");
        DB::statement("ALTER TABLE exam_sets ADD CONSTRAINT exam_sets_result_visibility_check CHECK (result_visibility IN ('after_subtest','after_exam','after_window'))");
        DB::statement("ALTER TABLE exam_sets ADD CONSTRAINT exam_sets_review_visibility_check CHECK (review_visibility IN ('never','after_exam','after_window'))");
        DB::statement('ALTER TABLE exam_sets ADD CONSTRAINT exam_sets_duration_check CHECK (duration_seconds > 0)');
        DB::statement('ALTER TABLE exam_sets ADD CONSTRAINT exam_sets_attempt_check CHECK (max_attempts IS NULL OR max_attempts > 0)');
        DB::statement("ALTER TABLE exam_subtests ADD CONSTRAINT exam_subtests_navigation_check CHECK (navigation_mode IN ('free','sequential_answer_required','sequential_no_backtrack'))");
        DB::statement('ALTER TABLE exam_subtests ADD CONSTRAINT exam_subtests_limits_check CHECK (duration_seconds > 0 AND question_limit > 0)');
        DB::statement("ALTER TABLE exam_instruction_versions ADD CONSTRAINT exam_instruction_context_check CHECK ((context = 'general' AND subtest_id IS NULL) OR (context = 'subtest' AND subtest_id IS NOT NULL))");
        DB::statement('ALTER TABLE exam_set_items ADD CONSTRAINT exam_set_items_points_check CHECK (points_correct > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_audit_events');
        Schema::dropIfExists('exam_publication_items');
        Schema::dropIfExists('exam_publication_subtests');
        Schema::dropIfExists('exam_publications');
        Schema::dropIfExists('exam_set_items');
        Schema::dropIfExists('exam_instruction_versions');
        Schema::dropIfExists('exam_subtests');
        Schema::dropIfExists('exam_sets');
    }
};
