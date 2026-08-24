<?php

namespace Database\Seeders;

use App\Enums\LiveClassStatus;
use App\Models\Feature;
use App\Models\LiveClass;
use App\Models\LiveClassSecret;
use App\Models\Season;
use App\Models\Stage;
use App\Models\User;
use App\Support\Demo\DemoEnvironmentGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class LiveClassDemoSeeder extends Seeder
{
    public function run(DemoEnvironmentGuard $guard): void
    {
        $guard->assertCanSeed();
        $this->call(FlashcardGroupDemoSeeder::class);
        DB::transaction(function (): void {
            $season = Season::query()->where('is_default', true)->firstOrFail();
            $stage = Stage::query()->whereBelongsTo($season)->where('code', 'STAGE_2')->firstOrFail();
            $feature = Feature::query()->where('key', 'live_class.premium.join')->firstOrFail();
            $mentor = User::query()->where('email', 'mentor@career.test')->firstOrFail();
            $definitions = [
                ['Draft Kurikulum', LiveClassStatus::Draft, now()->addDays(20), null],
                ['Kelas Terjadwal', LiveClassStatus::Scheduled, now()->addDays(14), null],
                ['Kelas Upcoming', LiveClassStatus::Scheduled, now()->addDays(2), null],
                ['Kelas Live', LiveClassStatus::Scheduled, now()->subMinutes(15), null],
                ['Kelas Berakhir', LiveClassStatus::Scheduled, now()->subDays(2), null],
                ['Kelas Dibatalkan', LiveClassStatus::Cancelled, now()->addDay(), now()],
            ];
            foreach ($definitions as $index => [$title, $status, $startsAt, $cancelledAt]) {
                $endsAt = $startsAt->copy()->addHours(2);
                $liveClass = LiveClass::query()->updateOrCreate(
                    ['season_id' => $season->getKey(), 'title' => $title],
                    ['stage_id' => $stage->getKey(), 'mentor_user_id' => $mentor->getKey(), 'required_feature_id' => $feature->getKey(), 'description' => 'Kelas demo original untuk memverifikasi lifecycle dan akses server.', 'provider' => 'zoom', 'provider_event_id' => 'demo-event-'.($index + 1), 'status' => $status, 'is_free' => false, 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'join_window_open_at' => $startsAt->copy()->subMinutes(30), 'join_window_close_at' => $endsAt, 'cancelled_at' => $cancelledAt, 'published_at' => $status === LiveClassStatus::Draft ? null : now()],
                );
                LiveClassSecret::query()->updateOrCreate(['live_class_id' => $liveClass->getKey()], ['join_url_encrypted' => 'https://zoom.example.test/j/'.($index + 1), 'passcode_encrypted' => 'demo-passcode-'.($index + 1)]);
            }
        });
    }
}
