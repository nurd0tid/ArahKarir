<?php

namespace Database\Seeders;

use App\Enums\LearningResourceStatus;
use App\Enums\LearningResourceType;
use App\Enums\StageStatus;
use App\Models\Feature;
use App\Models\LearningResource;
use App\Models\Season;
use App\Models\Stage;
use App\Support\Demo\DemoEnvironmentGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class LearningDemoSeeder extends Seeder
{
    public function run(DemoEnvironmentGuard $guard): void
    {
        $guard->assertCanSeed();
        $this->call(CommerceDemoSeeder::class);

        DB::transaction(function (): void {
            $season = Season::query()->where('is_default', true)->firstOrFail();
            $stageDefinitions = [
                'STAGE_1' => ['Tahap 1', 'stage-1', 'Bangun fondasi melalui tryout, booster, kelas, rekaman, dan materi terstruktur.'],
                'STAGE_2' => ['Tahap 2', 'stage-2', 'Perdalam kompetensi dengan simulasi dan pembelajaran yang dipetakan per kategori.'],
                'STAGE_3' => ['Tahap 3', 'stage-3', 'Siapkan tahap lanjutan dengan latihan cepat, kelas, rekaman, dan materi pendamping.'],
            ];

            foreach ($stageDefinitions as $order => $definition) {
                [$name, $slug, $intro] = $definition;
                $stage = Stage::query()->updateOrCreate(
                    ['season_id' => $season->getKey(), 'code' => (string) $order],
                    ['name' => $name, 'slug' => $slug, 'intro' => $intro, 'display_order' => array_search($order, array_keys($stageDefinitions), true) + 1, 'status' => StageStatus::Active, 'metadata' => []],
                );
                $this->seedResources($season, $stage);
            }
        });
    }

    private function seedResources(Season $season, Stage $stage): void
    {
        $number = (int) str($stage->code)->afterLast('_')->toString();
        $requirements = [
            LearningResourceType::Tryout->value => $number === 1 ? null : "stage.{$number}.tryout.execute",
            LearningResourceType::Booster->value => "stage.{$number}.booster.execute",
            LearningResourceType::LiveClass->value => 'live_class.premium.join',
            LearningResourceType::Recording->value => "stage.{$number}.recording.read",
            LearningResourceType::Material->value => "stage.{$number}.material.read",
        ];
        $definitions = [
            LearningResourceType::Tryout->value => ['Tryout '.$stage->name, 'Simulasi terstruktur dengan kebijakan attempt dan penilaian server.', ['count_label' => $number === 1 ? '1 set gratis' : '5 paket simulasi', 'xp_label' => 'Potensi XP', 'badges' => $number === 2 ? ['TPU', 'TPK', 'TBI'] : ['Latihan terstruktur']]],
            LearningResourceType::Booster->value => ['Booster '.$stage->name, 'Asah kemampuan lewat paket latihan yang terpisah dari ranked tryout.', ['count_label' => 'Paket latihan', 'xp_label' => 'Potensi XP', 'badges' => ['Latihan mandiri']]],
            LearningResourceType::LiveClass->value => ['Live Class '.$stage->name, 'Lihat jadwal kelas; link meeting tidak pernah berada di payload katalog.', ['schedule_label' => 'Upcoming · jadwal publik akan ditampilkan di sini', 'badges' => ['Upcoming']]],
            LearningResourceType::Recording->value => ['Rekaman Live Class', 'Tonton ulang kelas yang telah berakhir sesuai entitlement rekaman.', ['count_label' => 'Daftar rekaman', 'badges' => ['Video']]],
            LearningResourceType::Material->value => ['Materi '.$stage->name, 'Baca materi pendamping yang dipublikasikan untuk tahap ini.', ['count_label' => 'Materi terurut', 'badges' => ['Catatan', 'PDF']]],
        ];

        foreach ($definitions as $displayOrder => $definition) {
            $type = (string) $displayOrder;
            $featureKey = $requirements[$type];
            $feature = $featureKey === null ? null : Feature::query()->where('key', $featureKey)->firstOrFail();
            [$title, $summary, $metadata] = $definition;
            LearningResource::query()->updateOrCreate(
                ['stage_id' => $stage->getKey(), 'resource_type' => $type],
                [
                    'season_id' => $season->getKey(),
                    'required_feature_id' => $feature?->getKey(),
                    'title' => $title,
                    'summary' => $summary,
                    'status' => $type === LearningResourceType::LiveClass->value ? LearningResourceStatus::Upcoming : LearningResourceStatus::Published,
                    'is_free' => $feature === null,
                    'public_metadata' => $metadata,
                    'starts_at' => $type === LearningResourceType::LiveClass->value ? now()->addWeek() : null,
                    'published_at' => now(),
                    'display_order' => array_search($type, array_keys($definitions), true) + 1,
                ],
            );
        }
    }
}
