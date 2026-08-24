<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->ulid('public_id')->nullable()->unique()->after('id');
            $table->string('account_status', 20)->default('active')->index()->after('email_verified_at');
        });

        DB::table('users')->orderBy('id')->eachById(function (object $user): void {
            DB::table('users')->where('id', $user->id)->update(['public_id' => (string) Str::ulid()]);
        });

        DB::statement('ALTER TABLE users ALTER COLUMN public_id SET NOT NULL');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_account_status_check CHECK (account_status IN ('active', 'suspended', 'disabled'))");

        Schema::create('member_profiles', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('completion_percent')->default(0);
            $table->timestampTz('profile_completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('legal_documents', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('type', 20);
            $table->string('version', 80);
            $table->timestampTz('effective_at');
            $table->char('content_hash', 64);
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
            $table->unique(['type', 'version']);
        });

        Schema::create('legal_consents', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('legal_document_id')->constrained('legal_documents')->restrictOnDelete();
            $table->timestampTz('accepted_at');
            $table->char('ip_hash', 64)->nullable();
            $table->char('user_agent_hash', 64)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'legal_document_id']);
        });

        Schema::create('email_verification_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('purpose', 40)->default('registration');
            $table->string('status', 24)->default('pending');
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('verified_at')->nullable();
            $table->timestampTz('invalidated_at')->nullable();
            $table->timestampTz('expires_at');
            $table->timestamps();
            $table->index(['user_id', 'purpose', 'status']);
            $table->index(['status', 'expires_at']);
        });

        DB::statement("ALTER TABLE legal_documents ADD CONSTRAINT legal_documents_type_check CHECK (type IN ('terms', 'privacy'))");
        DB::statement("ALTER TABLE email_verification_events ADD CONSTRAINT email_verification_events_status_check CHECK (status IN ('pending', 'sent', 'verified', 'invalidated', 'attempts_exceeded', 'delivery_failed'))");

        $now = now();
        DB::table('legal_documents')->insert([
            [
                'public_id' => '01K3M9T7QK0000000000000001',
                'type' => 'terms',
                'version' => 'terms-v1.0',
                'effective_at' => '2026-08-23 00:00:00+07',
                'content_hash' => '7b6bfd1187e79445531c0fce0864d478b7ef024714de697dffb87f23b1f1f252',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'public_id' => '01K3M9T7QK0000000000000002',
                'type' => 'privacy',
                'version' => 'privacy-v1.0',
                'effective_at' => '2026-08-23 00:00:00+07',
                'content_hash' => '656f9d675a561099714660766a86bbf0564b3e500d0b7d2ad25bb1d175b6fce4',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('email_verification_events');
        Schema::dropIfExists('legal_consents');
        Schema::dropIfExists('legal_documents');
        Schema::dropIfExists('member_profiles');

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_account_status_check');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['public_id', 'account_status']);
        });
    }
};
