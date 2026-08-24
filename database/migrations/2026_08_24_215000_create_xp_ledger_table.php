<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xp_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('season_id')->nullable()->constrained('seasons')->restrictOnDelete();
            $table->string('event_type', 40);
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->integer('points');
            $table->string('idempotency_key', 160)->unique();
            $table->jsonb('safe_metadata')->nullable();
            $table->timestampTz('created_at');
            $table->index(['user_id', 'season_id', 'created_at']);
            $table->index(['source_type', 'source_id']);
        });

        DB::statement("ALTER TABLE xp_ledger ADD CONSTRAINT xp_ledger_event_check CHECK (event_type IN ('profile_completed','exam_completed','booster_completed','material_completed','live_class_attended','streak_achieved','manual_adjustment'))");
        DB::statement("ALTER TABLE xp_ledger ADD CONSTRAINT xp_ledger_source_check CHECK (source_type IN ('profile','exam_attempt','material','live_class','streak','manual'))");
        DB::statement('ALTER TABLE xp_ledger ADD CONSTRAINT xp_ledger_points_check CHECK (points <> 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('xp_ledger');
    }
};
