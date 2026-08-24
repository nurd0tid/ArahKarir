<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_sessions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->char('session_fingerprint_hash', 64)->unique();
            $table->string('device_label', 120);
            $table->char('user_agent_hash', 64)->nullable();
            $table->char('last_ip_hash', 64)->nullable();
            $table->timestampTz('first_seen_at');
            $table->timestampTz('last_seen_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->string('revoked_reason', 40)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'revoked_at', 'last_seen_at']);
        });

        Schema::create('login_challenges', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->char('secret_digest', 64);
            $table->boolean('remember')->default(false);
            $table->string('device_label', 120);
            $table->char('user_agent_hash', 64)->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->timestampTz('expires_at');
            $table->timestampTz('consumed_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'expires_at']);
        });

        Schema::create('security_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 40);
            $table->ulid('request_id')->nullable()->index();
            $table->char('identifier_hash', 64)->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->string('device_label', 120)->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestampTz('occurred_at');
            $table->timestamps();
            $table->index(['user_id', 'event', 'occurred_at']);
            $table->index(['event', 'occurred_at']);
        });

        DB::statement("ALTER TABLE user_sessions ADD CONSTRAINT user_sessions_revoked_reason_check CHECK (revoked_reason IS NULL OR revoked_reason IN ('logout', 'takeover', 'expired', 'admin_revoke', 'user_revoke', 'security_policy'))");
        DB::statement("ALTER TABLE security_events ADD CONSTRAINT security_events_event_check CHECK (event IN ('login_failed', 'login_succeeded', 'device_conflict', 'session_takeover', 'session_revoked', 'logout'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('security_events');
        Schema::dropIfExists('login_challenges');
        Schema::dropIfExists('user_sessions');
    }
};
