<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_assets', function (Blueprint $table): void {
            $table->string('provider', 30)->default('cloudinary')->after('created_by_user_id');
            $table->string('purpose', 40)->nullable()->after('provider');
            $table->decimal('duration_seconds', 12, 3)->nullable()->after('height');
            $table->string('checksum', 128)->nullable()->after('duration_seconds');
            $table->index(['provider', 'purpose', 'status'], 'media_assets_provider_purpose_status_idx');
        });

        DB::statement("ALTER TABLE media_assets ADD CONSTRAINT media_assets_provider_check CHECK (provider IN ('cloudinary'))");
        DB::statement("ALTER TABLE media_assets ADD CONSTRAINT media_assets_resource_type_check CHECK (resource_type IN ('image', 'video', 'raw'))");
        DB::statement("ALTER TABLE media_assets ADD CONSTRAINT media_assets_delivery_type_check CHECK (delivery_type IN ('upload', 'private', 'authenticated'))");
        DB::statement("ALTER TABLE media_assets ADD CONSTRAINT media_assets_protected_delivery_check CHECK (visibility = 'public' OR delivery_type IN ('private', 'authenticated'))");
        DB::statement('ALTER TABLE media_assets ADD CONSTRAINT media_assets_positive_metadata_check CHECK (bytes > 0 AND (duration_seconds IS NULL OR duration_seconds >= 0))');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE media_assets DROP CONSTRAINT IF EXISTS media_assets_positive_metadata_check');
        DB::statement('ALTER TABLE media_assets DROP CONSTRAINT IF EXISTS media_assets_protected_delivery_check');
        DB::statement('ALTER TABLE media_assets DROP CONSTRAINT IF EXISTS media_assets_delivery_type_check');
        DB::statement('ALTER TABLE media_assets DROP CONSTRAINT IF EXISTS media_assets_resource_type_check');
        DB::statement('ALTER TABLE media_assets DROP CONSTRAINT IF EXISTS media_assets_provider_check');

        Schema::table('media_assets', function (Blueprint $table): void {
            $table->dropIndex('media_assets_provider_purpose_status_idx');
            $table->dropColumn(['provider', 'purpose', 'duration_seconds', 'checksum']);
        });
    }
};
