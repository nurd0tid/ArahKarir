<?php

namespace Database\Seeders;

use App\Enums\VideoLessonStatus;
use App\Enums\VideoProvider;
use App\Models\Feature;
use App\Models\LiveClass;
use App\Models\MediaAsset;
use App\Models\Season;
use App\Models\Stage;
use App\Models\VideoLesson;
use App\Support\Demo\DemoEnvironmentGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class RecordingDemoSeeder extends Seeder
{
    public function run(DemoEnvironmentGuard $guard): void
    {
        $guard->assertCanSeed();
        $this->call(LiveClassDemoSeeder::class);
        DB::transaction(function (): void {
            $season = Season::query()->where('is_default', true)->firstOrFail();
            $stage = Stage::query()->whereBelongsTo($season)->where('code', 'STAGE_2')->firstOrFail();
            $feature = Feature::query()->where('key', 'recording.premium.read')->firstOrFail();
            $ended = LiveClass::query()->where('title', 'Kelas Berakhir')->firstOrFail();
            $asset = MediaAsset::query()->updateOrCreate(['cloudinary_public_id' => 'demo/protected/recording-stage-2'], ['provider' => 'cloudinary', 'purpose' => 'premium_video', 'resource_type' => 'video', 'delivery_type' => 'authenticated', 'format' => 'mp4', 'mime_type' => 'video/mp4', 'bytes' => 1024, 'width' => 1920, 'height' => 1080, 'duration_seconds' => 4200, 'folder' => 'demo/protected', 'visibility' => 'protected', 'status' => 'ready']);
            VideoLesson::query()->updateOrCreate(['season_id' => $season->getKey(), 'title' => 'Rekaman Demo Kebanksentralan'], ['stage_id' => $stage->getKey(), 'live_class_id' => $ended->getKey(), 'media_asset_id' => null, 'required_feature_id' => null, 'description' => 'Demo non-sensitive original dengan provider allowlisted.', 'provider' => VideoProvider::YouTube, 'provider_asset_id' => 'M7lc1UVf-VE', 'visibility' => 'public', 'status' => VideoLessonStatus::Published, 'is_free' => true, 'progress_enabled' => false, 'duration_seconds' => 3600, 'published_at' => now(), 'display_order' => 1]);
            $legacySample = VideoLesson::query()->where('season_id', $season->getKey())->where('title', 'Rekaman Trial Terbatas')->first();
            if ($legacySample !== null) {
                $legacySample->forceFill(['title' => 'Rekaman Contoh Gratis'])->save();
            }
            VideoLesson::query()->updateOrCreate(['season_id' => $season->getKey(), 'title' => 'Rekaman Contoh Gratis'], ['stage_id' => $stage->getKey(), 'live_class_id' => $ended->getKey(), 'media_asset_id' => null, 'required_feature_id' => null, 'description' => 'Rekaman demo non-sensitive yang dapat dibuka Member Free.', 'provider' => VideoProvider::YouTube, 'provider_asset_id' => 'M7lc1UVf-VE', 'visibility' => 'public', 'status' => VideoLessonStatus::Published, 'is_free' => true, 'progress_enabled' => false, 'duration_seconds' => 900, 'published_at' => now(), 'display_order' => 2]);
            foreach ([['Rekaman Premium Terlindungi', VideoLessonStatus::Published, 3], ['Rekaman Sedang Diproses', VideoLessonStatus::Processing, 4]] as [$title,$status,$order]) {
                VideoLesson::query()->updateOrCreate(['season_id' => $season->getKey(), 'title' => $title], ['stage_id' => $stage->getKey(), 'live_class_id' => $ended->getKey(), 'media_asset_id' => $asset->getKey(), 'required_feature_id' => $feature->getKey(), 'description' => 'Recording premium melalui protected provider path.', 'provider' => VideoProvider::Cloudinary, 'provider_asset_id' => 'demo/protected/recording-stage-2', 'visibility' => 'protected', 'status' => $status, 'is_free' => false, 'progress_enabled' => true, 'duration_seconds' => 4200, 'published_at' => $status === VideoLessonStatus::Published ? now() : null, 'display_order' => $order]);
            }
        });
    }
}
