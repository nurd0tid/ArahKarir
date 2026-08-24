<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('event_type', 48);
            $table->string('channel', 16)->default('email');
            $table->string('template_key', 80);
            $table->string('idempotency_key', 180)->unique();
            $table->char('recipient_hash', 64);
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestampTz('not_before')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('failed_at')->nullable();
            $table->string('last_error_code', 120)->nullable();
            $table->timestamps();
            $table->index(['status', 'not_before']);
            $table->index(['user_id', 'created_at']);
            $table->index(['event_type', 'created_at']);
        });
        DB::statement("ALTER TABLE notification_deliveries ADD CONSTRAINT notification_deliveries_status_check CHECK (status IN ('pending','processing','sent','failed','skipped'))");
        DB::statement("ALTER TABLE notification_deliveries ADD CONSTRAINT notification_deliveries_channel_check CHECK (channel IN ('email'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
    }
};
