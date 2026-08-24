<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('exam_set_id')->constrained('exam_sets')->restrictOnDelete();
            $table->foreignId('exam_publication_id')->constrained('exam_publications')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('attempt_no');
            $table->string('status', 24)->default('active');
            $table->timestampTz('started_at');
            $table->timestampTz('expires_at');
            $table->timestampTz('submitted_at')->nullable();
            $table->timestampTz('last_heartbeat_at')->nullable();
            $table->decimal('final_score', 12, 3)->nullable();
            $table->decimal('max_score', 12, 3)->nullable();
            $table->decimal('normalized_score', 8, 3)->nullable();
            $table->unsignedInteger('correct_count')->nullable();
            $table->unsignedInteger('wrong_count')->nullable();
            $table->unsignedInteger('unanswered_count')->nullable();
            $table->unsignedBigInteger('duration_ms')->nullable();
            $table->string('scoring_version', 40);
            $table->string('ranking_attempt_policy', 24);
            $table->boolean('ranking_eligible_snapshot');
            $table->string('result_visibility_snapshot', 24);
            $table->string('review_visibility_snapshot', 24);
            $table->foreignId('general_instruction_version_id')->constrained('exam_instruction_versions')->restrictOnDelete();
            $table->timestampTz('invalidated_at')->nullable();
            $table->foreignId('invalidated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('invalidation_reason')->nullable();
            $table->timestamps();
            $table->unique(['exam_publication_id', 'user_id', 'attempt_no']);
            $table->index(['user_id', 'status', 'expires_at']);
            $table->index(['exam_publication_id', 'status', 'submitted_at']);
        });
        DB::statement("CREATE UNIQUE INDEX exam_attempts_one_active_unique ON exam_attempts (exam_publication_id, user_id) WHERE status = 'active'");

        Schema::create('exam_attempt_subtests', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('publication_subtest_id')->constrained('exam_publication_subtests')->restrictOnDelete();
            $table->foreignId('instruction_version_id')->constrained('exam_instruction_versions')->restrictOnDelete();
            $table->string('status', 24)->default('pending');
            $table->unsignedInteger('display_order');
            $table->string('navigation_mode', 40);
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('finalized_at')->nullable();
            $table->string('finalization_reason', 24)->nullable();
            $table->unsignedBigInteger('duration_ms')->nullable();
            $table->unsignedInteger('answered_count')->default(0);
            $table->unsignedInteger('question_count');
            $table->decimal('final_score', 12, 3)->nullable();
            $table->decimal('max_score', 12, 3)->nullable();
            $table->decimal('normalized_score', 8, 3)->nullable();
            $table->unsignedInteger('correct_count')->nullable();
            $table->unsignedInteger('wrong_count')->nullable();
            $table->unsignedInteger('unanswered_count')->nullable();
            $table->unsignedInteger('current_position')->default(1);
            $table->unsignedInteger('highest_position')->default(1);
            $table->timestamps();
            $table->unique(['exam_attempt_id', 'publication_subtest_id']);
            $table->unique(['exam_attempt_id', 'display_order']);
            $table->index(['exam_attempt_id', 'status']);
        });

        Schema::create('exam_attempt_items', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('attempt_subtest_id')->constrained('exam_attempt_subtests')->cascadeOnDelete();
            $table->foreignId('publication_item_id')->constrained('exam_publication_items')->restrictOnDelete();
            $table->foreignId('question_version_id')->constrained('question_versions')->restrictOnDelete();
            $table->unsignedInteger('display_order');
            $table->jsonb('option_order');
            $table->decimal('points_correct', 8, 3);
            $table->decimal('points_wrong', 8, 3);
            $table->decimal('points_unanswered', 8, 3);
            $table->timestamps();
            $table->unique(['exam_attempt_id', 'publication_item_id']);
            $table->unique(['attempt_subtest_id', 'display_order']);
            $table->index(['exam_attempt_id', 'question_version_id']);
        });

        Schema::create('exam_answers', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('attempt_item_id')->unique()->constrained('exam_attempt_items')->cascadeOnDelete();
            $table->jsonb('answer_json');
            $table->unsignedBigInteger('client_seq');
            $table->timestampTz('saved_at');
            $table->timestampTz('scored_at')->nullable();
            $table->decimal('awarded_points', 8, 3)->nullable();
            $table->boolean('is_correct')->nullable();
            $table->timestamps();
            $table->index(['exam_attempt_id', 'saved_at']);
        });

        Schema::create('exam_attempt_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 60);
            $table->string('request_id', 36)->nullable();
            $table->jsonb('safe_metadata')->nullable();
            $table->timestampTz('created_at');
            $table->index(['exam_attempt_id', 'created_at']);
        });

        DB::statement("ALTER TABLE exam_attempts ADD CONSTRAINT exam_attempts_status_check CHECK (status IN ('active','submitted','finished_early','auto_submitted','invalidated'))");
        DB::statement('ALTER TABLE exam_attempts ADD CONSTRAINT exam_attempts_time_check CHECK (expires_at > started_at)');
        DB::statement("ALTER TABLE exam_attempt_subtests ADD CONSTRAINT exam_attempt_subtests_status_check CHECK (status IN ('pending','active','submitted','auto_submitted'))");
        DB::statement("ALTER TABLE exam_attempt_subtests ADD CONSTRAINT exam_attempt_subtests_navigation_check CHECK (navigation_mode IN ('free','sequential_answer_required','sequential_no_backtrack'))");
        DB::statement("ALTER TABLE exam_attempt_subtests ADD CONSTRAINT exam_attempt_subtests_reason_check CHECK (finalization_reason IS NULL OR finalization_reason IN ('submitted','finished_early','auto_submitted'))");
        DB::statement('ALTER TABLE exam_attempt_subtests ADD CONSTRAINT exam_attempt_subtests_position_check CHECK (current_position >= 1 AND highest_position >= current_position AND current_position <= question_count AND highest_position <= question_count)');
        DB::statement('ALTER TABLE exam_answers ADD CONSTRAINT exam_answers_client_seq_check CHECK (client_seq >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempt_events');
        Schema::dropIfExists('exam_answers');
        Schema::dropIfExists('exam_attempt_items');
        Schema::dropIfExists('exam_attempt_subtests');
        Schema::dropIfExists('exam_attempts');
    }
};
