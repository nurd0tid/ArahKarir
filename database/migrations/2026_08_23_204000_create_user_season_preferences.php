<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_season_preferences', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('season_id')->constrained('seasons')->restrictOnDelete();
            $table->timestampTz('selected_at');
            $table->timestamps();
            $table->index(['season_id', 'selected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_season_preferences');
    }
};
