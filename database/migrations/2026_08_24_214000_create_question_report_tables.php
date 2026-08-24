<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_reports', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('season_id')->constrained('seasons')->restrictOnDelete();
            $table->foreignId('stage_id')->constrained('stages')->restrictOnDelete();
            $table->foreignId('exam_set_id')->constrained('exam_sets')->restrictOnDelete();
            $table->foreignId('exam_subtest_id')->constrained('exam_subtests')->restrictOnDelete();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->restrictOnDelete();
            $table->foreignId('exam_attempt_item_id')->constrained('exam_attempt_items')->restrictOnDelete();
            $table->foreignId('question_version_id')->constrained('question_versions')->restrictOnDelete();
            $table->text('reason_text');
            $table->string('triage_issue_type', 40)->nullable();
            $table->string('status', 32)->default('open');
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resolution_code', 40)->nullable();
            $table->text('resolution_note')->nullable();
            $table->foreignId('replacement_question_version_id')->nullable()->constrained('question_versions')->restrictOnDelete();
            $table->unsignedInteger('reported_remaining_seconds')->nullable();
            $table->jsonb('presentation_snapshot')->nullable();
            $table->string('request_id', 36)->nullable();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['question_version_id', 'status']);
            $table->index(['assigned_to_user_id', 'status']);
            $table->index(['exam_attempt_id', 'exam_attempt_item_id']);
        });
        DB::statement("CREATE UNIQUE INDEX question_reports_one_open_per_item ON question_reports (user_id, exam_attempt_id, exam_attempt_item_id) WHERE status IN ('open','under_review','needs_content_fix')");

        Schema::create('question_report_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('question_report_id')->constrained('question_reports')->cascadeOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 60);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->text('notes')->nullable();
            $table->string('request_id', 36)->nullable();
            $table->timestampTz('created_at');
            $table->index(['question_report_id', 'created_at']);
        });

        Schema::create('exam_regrade_runs', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('question_report_id')->constrained('question_reports')->restrictOnDelete();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('old_score', 12, 3);
            $table->decimal('new_score', 12, 3);
            $table->text('reason');
            $table->string('request_id', 36)->nullable();
            $table->timestampTz('created_at');
            $table->unique(['question_report_id', 'exam_attempt_id']);
        });

        DB::statement("ALTER TABLE question_reports ADD CONSTRAINT question_reports_status_check CHECK (status IN ('open','under_review','needs_content_fix','resolved','no_issue','closed'))");
        DB::statement("ALTER TABLE question_reports ADD CONSTRAINT question_reports_issue_check CHECK (triage_issue_type IS NULL OR triage_issue_type IN ('typo_or_wording','ambiguous_question','option_problem','image_or_media_problem','suspected_answer_problem','technical_rendering_problem','other'))");
        DB::statement('ALTER TABLE question_reports ADD CONSTRAINT question_reports_reason_length_check CHECK (char_length(reason_text) BETWEEN 10 AND 1000)');
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_regrade_runs');
        Schema::dropIfExists('question_report_events');
        Schema::dropIfExists('question_reports');
    }
};
