<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_stage_progressions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->foreignId('stage_id')->constrained('stages')->cascadeOnDelete();
            $table->string('status', 20)->default('current');
            $table->decimal('best_score', 8, 3)->nullable();
            $table->unsignedInteger('qualifying_attempts')->default(0);
            $table->foreignId('completed_by_attempt_id')->nullable()->constrained('exam_attempts')->nullOnDelete();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'season_id', 'stage_id'], 'member_stage_progress_unique');
            $table->foreign(['stage_id', 'season_id'], 'member_stage_progress_stage_season_fk')->references(['id', 'season_id'])->on('stages')->cascadeOnDelete();
            $table->index(['user_id', 'season_id', 'status'], 'member_stage_progress_current_index');
        });

        DB::statement("ALTER TABLE member_stage_progressions ADD CONSTRAINT member_stage_progress_status_check CHECK (status IN ('current','completed'))");
        DB::statement('ALTER TABLE member_stage_progressions ADD CONSTRAINT member_stage_progress_score_check CHECK (best_score IS NULL OR (best_score >= 0 AND best_score <= 100))');
        DB::statement("ALTER TABLE member_stage_progressions ADD CONSTRAINT member_stage_progress_completion_check CHECK ((status = 'completed' AND completed_at IS NOT NULL) OR (status = 'current' AND completed_at IS NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('member_stage_progressions');
    }
};
