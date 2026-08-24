<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_categories', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->foreignId('stage_id')->constrained('stages')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('question_categories')->restrictOnDelete();
            $table->string('code', 60);
            $table->string('name', 140);
            $table->string('slug', 160);
            $table->string('status', 20)->default('active');
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->unique(['season_id', 'code']);
            $table->unique(['season_id', 'slug']);
            $table->index(['stage_id', 'status', 'display_order']);
        });
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('category_id')->constrained('question_categories')->restrictOnDelete();
            $table->string('question_type', 40);
            $table->string('status', 20)->default('draft');
            $table->string('difficulty', 20)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['category_id', 'status', 'question_type']);
        });
        Schema::create('question_versions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('question_id')->constrained('questions')->restrictOnDelete();
            $table->unsignedInteger('version_no');
            $table->text('stem_html');
            $table->text('explanation_html')->nullable();
            $table->jsonb('renderer_metadata')->default(DB::raw("'{}'::jsonb"));
            $table->string('status', 20)->default('draft');
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('locked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['question_id', 'version_no']);
            $table->index(['question_id', 'status', 'version_no']);
        });
        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('question_version_id')->constrained('question_versions')->cascadeOnDelete();
            $table->string('option_key', 40);
            $table->text('body_html');
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->unique(['question_version_id', 'option_key']);
            $table->index(['question_version_id', 'display_order']);
        });
        Schema::create('question_answer_keys', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('question_version_id')->unique()->constrained('question_versions')->restrictOnDelete();
            $table->string('answer_type', 40);
            $table->jsonb('correct_answer_json');
            $table->jsonb('scoring_config')->default(DB::raw("'{}'::jsonb"));
            $table->timestamps();
        });
        Schema::create('question_import_batches', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('staged');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('invalid_rows')->default(0);
            $table->timestampTz('committed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('question_import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('question_import_batches')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->jsonb('source_data');
            $table->jsonb('validation_errors')->nullable();
            $table->foreignId('question_id')->nullable()->constrained('questions')->nullOnDelete();
            $table->timestamps();
            $table->unique(['batch_id', 'row_number']);
        });
        Schema::create('question_audit_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('question_id')->constrained('questions')->restrictOnDelete();
            $table->foreignId('question_version_id')->nullable()->constrained('question_versions')->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->ulid('request_id')->nullable();
            $table->jsonb('safe_metadata')->nullable();
            $table->timestampTz('created_at');
            $table->index(['question_id', 'created_at']);
        });
        DB::statement("ALTER TABLE question_categories ADD CONSTRAINT question_categories_status_check CHECK (status IN ('active','archived'))");
        DB::statement("ALTER TABLE questions ADD CONSTRAINT questions_type_check CHECK (question_type IN ('single_choice','multiple_choice','tri_state_statement','numeric_input','short_text_exact','passage_single_choice','image_single_choice','speed_item'))");
        DB::statement("ALTER TABLE questions ADD CONSTRAINT questions_status_check CHECK (status IN ('draft','in_review','approved','published','archived'))");
        DB::statement("ALTER TABLE question_versions ADD CONSTRAINT question_versions_status_check CHECK (status IN ('draft','published','archived'))");
        DB::statement("ALTER TABLE question_import_batches ADD CONSTRAINT question_import_batches_status_check CHECK (status IN ('staged','validated','committed','failed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('question_audit_events');
        Schema::dropIfExists('question_import_rows');
        Schema::dropIfExists('question_import_batches');
        Schema::dropIfExists('question_answer_keys');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('question_versions');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('question_categories');
    }
};
