<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_classes', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->foreignId('stage_id')->constrained('stages')->cascadeOnDelete();
            $table->foreignId('mentor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('required_feature_id')->nullable()->constrained('features')->restrictOnDelete();
            $table->string('title', 180);
            $table->text('description');
            $table->string('provider', 20)->default('zoom');
            $table->string('provider_event_id', 180)->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_free')->default(false);
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->timestampTz('join_window_open_at');
            $table->timestampTz('join_window_close_at');
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampTz('recording_available_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->foreign(['stage_id', 'season_id'], 'live_classes_stage_season_fk')->references(['id', 'season_id'])->on('stages')->cascadeOnDelete();
            $table->index(['season_id', 'stage_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
            $table->index(['mentor_user_id', 'starts_at']);
        });

        Schema::create('live_class_secrets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_class_id')->unique()->constrained('live_classes')->cascadeOnDelete();
            $table->text('join_url_encrypted');
            $table->text('passcode_encrypted')->nullable();
            $table->timestamps();
        });

        Schema::create('live_class_attendees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_class_id')->constrained('live_classes')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('first_join_at')->nullable();
            $table->timestampTz('last_join_at')->nullable();
            $table->unsignedInteger('join_count')->default(0);
            $table->string('attendance_status', 30)->nullable();
            $table->string('provider_attendance_ref', 180)->nullable();
            $table->timestamps();
            $table->unique(['live_class_id', 'user_id']);
            $table->index(['user_id', 'last_join_at']);
        });

        Schema::create('live_class_join_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('live_class_id')->constrained('live_classes')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->ulid('request_id');
            $table->string('source', 20)->default('web');
            $table->timestampTz('redirected_at');
            $table->timestamps();
            $table->index(['live_class_id', 'redirected_at']);
            $table->index(['user_id', 'redirected_at']);
        });

        DB::statement("ALTER TABLE live_classes ADD CONSTRAINT live_classes_status_check CHECK (status IN ('draft','scheduled','cancelled'))");
        DB::statement("ALTER TABLE live_classes ADD CONSTRAINT live_classes_provider_check CHECK (provider IN ('zoom','meet','other'))");
        DB::statement('ALTER TABLE live_classes ADD CONSTRAINT live_classes_access_check CHECK (is_free = true OR required_feature_id IS NOT NULL)');
        DB::statement('ALTER TABLE live_classes ADD CONSTRAINT live_classes_time_check CHECK (ends_at > starts_at AND join_window_open_at <= starts_at AND join_window_close_at > join_window_open_at AND join_window_close_at <= ends_at)');
        DB::statement("ALTER TABLE live_classes ADD CONSTRAINT live_classes_cancel_check CHECK ((status = 'cancelled' AND cancelled_at IS NOT NULL) OR (status <> 'cancelled' AND cancelled_at IS NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('live_class_join_events');
        Schema::dropIfExists('live_class_attendees');
        Schema::dropIfExists('live_class_secrets');
        Schema::dropIfExists('live_classes');
    }
};
