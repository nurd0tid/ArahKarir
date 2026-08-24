<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 2)->unique();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('province_id')->constrained('provinces')->restrictOnDelete();
            $table->string('code', 5)->unique();
            $table->string('name', 160);
            $table->string('type', 16);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['province_id', 'is_active', 'name']);
        });

        Schema::create('universities', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 40)->unique();
            $table->string('name', 180);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 60)->unique();
            $table->string('name', 180);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('seasons', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 60)->unique();
            $table->string('name', 160);
            $table->unsignedSmallInteger('year');
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_default')->default(false)->index();
            $table->boolean('is_selectable')->default(true);
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->boolean('requires_entitlement')->default(false);
            $table->string('required_entitlement_code', 120)->nullable();
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->timestamps();
            $table->index(['is_selectable', 'status', 'display_order']);
        });

        Schema::create('media_assets', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cloudinary_public_id', 255)->unique();
            $table->string('resource_type', 20)->default('image');
            $table->string('delivery_type', 30)->default('upload');
            $table->string('format', 20);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedBigInteger('provider_version')->nullable();
            $table->string('original_filename', 255)->nullable();
            $table->string('folder', 160);
            $table->string('visibility', 20)->default('public');
            $table->string('status', 20)->default('ready')->index();
            $table->timestamps();
        });

        Schema::table('member_profiles', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique()->after('user_id');
            $table->string('phone_whatsapp', 20)->nullable()->after('username');
            $table->foreignId('province_id')->nullable()->after('phone_whatsapp')->constrained('provinces')->restrictOnDelete();
            $table->foreignId('city_id')->nullable()->after('province_id')->constrained('cities')->restrictOnDelete();
            $table->string('university_choice', 20)->nullable()->after('city_id');
            $table->foreignId('university_id')->nullable()->after('university_choice')->constrained('universities')->restrictOnDelete();
            $table->string('university_other', 180)->nullable()->after('university_id');
            $table->string('major_choice', 20)->nullable()->after('university_other');
            $table->foreignId('major_id')->nullable()->after('major_choice')->constrained('majors')->restrictOnDelete();
            $table->string('major_other', 180)->nullable()->after('major_id');
            $table->unsignedSmallInteger('graduation_year')->nullable()->after('major_other');
            $table->string('know_us_from', 40)->nullable()->after('graduation_year');
            $table->string('avatar_kind', 20)->nullable()->after('know_us_from');
            $table->foreignId('avatar_media_asset_id')->nullable()->after('avatar_kind')->constrained('media_assets')->nullOnDelete();
        });

        DB::statement("ALTER TABLE cities ADD CONSTRAINT cities_type_check CHECK (type IN ('regency', 'city'))");
        DB::statement("ALTER TABLE seasons ADD CONSTRAINT seasons_status_check CHECK (status IN ('draft', 'upcoming', 'active', 'archived'))");
        DB::statement('ALTER TABLE seasons ADD CONSTRAINT seasons_entitlement_check CHECK ((requires_entitlement = false AND required_entitlement_code IS NULL) OR (requires_entitlement = true AND required_entitlement_code IS NOT NULL))');
        DB::statement('CREATE UNIQUE INDEX seasons_single_default ON seasons (is_default) WHERE is_default = true');
        DB::statement("ALTER TABLE media_assets ADD CONSTRAINT media_assets_visibility_check CHECK (visibility IN ('public', 'protected'))");
        DB::statement("ALTER TABLE media_assets ADD CONSTRAINT media_assets_status_check CHECK (status IN ('uploading', 'ready', 'failed', 'deleted'))");
        DB::statement("ALTER TABLE member_profiles ADD CONSTRAINT member_profiles_university_choice_check CHECK (university_choice IS NULL OR university_choice IN ('catalog', 'other', 'not_applicable'))");
        DB::statement("ALTER TABLE member_profiles ADD CONSTRAINT member_profiles_major_choice_check CHECK (major_choice IS NULL OR major_choice IN ('catalog', 'other', 'not_applicable'))");
        DB::statement("ALTER TABLE member_profiles ADD CONSTRAINT member_profiles_avatar_kind_check CHECK (avatar_kind IS NULL OR avatar_kind IN ('preset_female', 'preset_male', 'photo'))");
        DB::statement('ALTER TABLE member_profiles ADD CONSTRAINT member_profiles_completion_percent_check CHECK (completion_percent BETWEEN 0 AND 100)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE member_profiles DROP CONSTRAINT IF EXISTS member_profiles_completion_percent_check');
        DB::statement('ALTER TABLE member_profiles DROP CONSTRAINT IF EXISTS member_profiles_avatar_kind_check');
        DB::statement('ALTER TABLE member_profiles DROP CONSTRAINT IF EXISTS member_profiles_major_choice_check');
        DB::statement('ALTER TABLE member_profiles DROP CONSTRAINT IF EXISTS member_profiles_university_choice_check');

        Schema::table('member_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('avatar_media_asset_id');
            $table->dropConstrainedForeignId('major_id');
            $table->dropConstrainedForeignId('university_id');
            $table->dropConstrainedForeignId('city_id');
            $table->dropConstrainedForeignId('province_id');
            $table->dropColumn([
                'username', 'phone_whatsapp', 'university_choice', 'university_other',
                'major_choice', 'major_other', 'graduation_year', 'know_us_from', 'avatar_kind',
            ]);
        });

        Schema::dropIfExists('media_assets');
        Schema::dropIfExists('seasons');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('universities');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('provinces');
    }
};
