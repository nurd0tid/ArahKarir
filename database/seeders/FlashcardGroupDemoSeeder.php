<?php

namespace Database\Seeders;

use App\Enums\LearningContentStatus;
use App\Enums\LearningGroupProvider;
use App\Models\Feature;
use App\Models\Flashcard;
use App\Models\FlashcardCategory;
use App\Models\FlashcardDeck;
use App\Models\LearningGroup;
use App\Models\LearningGroupSecret;
use App\Models\Season;
use App\Support\Demo\DemoEnvironmentGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class FlashcardGroupDemoSeeder extends Seeder
{
    public function run(DemoEnvironmentGuard $guard): void
    {
        $guard->assertCanSeed();
        $this->call(LearningDemoSeeder::class);

        DB::transaction(function (): void {
            $season = Season::query()->where('is_default', true)->firstOrFail();
            $flashcardFeature = Feature::query()->where('key', 'flashcard.full.read')->firstOrFail();
            $groupFeature = Feature::query()->where('key', 'group.premium.read')->firstOrFail();
            $categories = [
                'Hubungan Internasional',
                'Kebanksentralan',
                'Kebijakan Fiskal',
                'Kebijakan Moneter',
                'Makroprudensial',
                'Mikroprudensial',
                'Pengetahuan Umum',
                'Sistem Pembayaran & Keuangan',
            ];

            foreach ($categories as $index => $name) {
                $category = FlashcardCategory::query()->updateOrCreate(
                    ['season_id' => $season->getKey(), 'slug' => str($name)->slug()->toString()],
                    ['name' => $name, 'status' => LearningContentStatus::Published, 'display_order' => $index + 1],
                );
                $previewLimit = $index < 3 ? 2 : 0;
                $deck = FlashcardDeck::query()->updateOrCreate(
                    ['season_id' => $season->getKey(), 'category_id' => $category->getKey()],
                    [
                        'required_feature_id' => $flashcardFeature->getKey(),
                        'title' => 'Fondasi '.$name,
                        'summary' => 'Kartu ringkas original untuk mengingat konsep inti '.$name.'.',
                        'status' => LearningContentStatus::Published,
                        'is_free' => $previewLimit > 0,
                        'free_preview_limit' => $previewLimit,
                        'display_order' => $index + 1,
                        'published_at' => now(),
                    ],
                );

                foreach (range(1, 4) as $cardOrder) {
                    Flashcard::query()->updateOrCreate(
                        ['deck_id' => $deck->getKey(), 'display_order' => $cardOrder],
                        [
                            'front_html' => '<p>Apa fokus konsep '.$cardOrder.' pada '.$name.'?</p>',
                            'back_html' => '<p>Konsep '.$cardOrder.' menekankan pemahaman konteks, tujuan kebijakan, dan dampaknya secara terukur.</p>',
                            'status' => LearningContentStatus::Published,
                        ],
                    );
                }
            }

            $groupDefinitions = [
                ['telegram', 'Telegram Gratis', 'Diskusi umum dan pengumuman belajar.', true, null, config('learning.demo_group_urls.telegram_free')],
                ['whatsapp', 'WhatsApp Gratis', 'Tempat bertanya dan saling menjaga ritme belajar.', true, null, config('learning.demo_group_urls.whatsapp_free')],
                ['whatsapp', 'WhatsApp Premium', 'Pendampingan komunitas intensif untuk pelanggan Complete.', false, $groupFeature->getKey(), config('learning.demo_group_urls.whatsapp_premium')],
            ];
            LearningGroup::query()
                ->where('season_id', $season->getKey())
                ->whereNotIn('name', collect($groupDefinitions)->pluck(1)->all())
                ->update(['status' => LearningContentStatus::Archived->value, 'published_at' => null]);

            foreach ($groupDefinitions as $index => [$provider, $name, $summary, $isFree, $featureId, $inviteUrl]) {
                $group = LearningGroup::query()->updateOrCreate(
                    ['season_id' => $season->getKey(), 'name' => $name],
                    [
                        'required_feature_id' => $featureId,
                        'provider' => LearningGroupProvider::from($provider),
                        'summary' => $summary,
                        'status' => LearningContentStatus::Published,
                        'is_free' => $isFree,
                        'display_order' => $index + 1,
                        'published_at' => now(),
                    ],
                );
                LearningGroupSecret::query()->updateOrCreate(
                    ['learning_group_id' => $group->getKey()],
                    ['invite_url_encrypted' => $inviteUrl],
                );
            }
        });
    }
}
