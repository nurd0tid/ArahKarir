<?php

namespace Database\Seeders;

use App\Actions\Exam\CreateQuestionVersion;
use App\Enums\QuestionCategoryStatus;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Enums\QuestionVersionStatus;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\Season;
use App\Models\Stage;
use App\Models\User;
use App\Support\Demo\DemoEnvironmentGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class QuestionBankDemoSeeder extends Seeder
{
    public function run(DemoEnvironmentGuard $guard, CreateQuestionVersion $createVersion): void
    {
        $guard->assertCanSeed();
        $this->call(LearningDemoSeeder::class);

        DB::transaction(function () use ($createVersion): void {
            $season = Season::query()->where('is_default', true)->firstOrFail();
            $actor = User::query()->where('email', 'admin@career.test')->firstOrFail();
            $stages = Stage::query()->whereBelongsTo($season)->get()->keyBy('code');
            $categories = [
                'S1_VERBAL' => ['STAGE_1', 'Verbal'],
                'S1_NUMERICAL' => ['STAGE_1', 'Numerical'],
                'S1_DIGIT_SYMBOL' => ['STAGE_1', 'Digit Symbol'],
                'S1_DIAGRAMMATICAL' => ['STAGE_1', 'Diagrammatical'],
                'S2_TPU' => ['STAGE_2', 'TPU'],
                'S2_TPK' => ['STAGE_2', 'TPK'],
                'S2_TBI_STRUCTURE' => ['STAGE_2', 'TBI Structure'],
                'S2_TBI_WRITTEN' => ['STAGE_2', 'TBI Written Expression'],
                'S2_TBI_READING' => ['STAGE_2', 'TBI Reading'],
                'S3_SPEED' => ['STAGE_3', 'Speed Test'],
            ];

            foreach ($categories as $order => $definition) {
                [$stageCode, $name] = $definition;
                QuestionCategory::query()->updateOrCreate(
                    ['season_id' => $season->getKey(), 'code' => (string) $order],
                    [
                        'stage_id' => $stages->get($stageCode)?->getKey(),
                        'name' => $name,
                        'slug' => str((string) $order)->lower()->replace('_', '-')->toString(),
                        'status' => QuestionCategoryStatus::Active,
                        'display_order' => array_search($order, array_keys($categories), true) + 1,
                    ],
                );
            }

            foreach ($this->questions() as $fixture) {
                $category = QuestionCategory::query()->where('season_id', $season->getKey())->where('code', $fixture['category'])->firstOrFail();
                $question = Question::query()->firstOrCreate(
                    ['category_id' => $category->getKey(), 'question_type' => $fixture['type']->value],
                    ['status' => QuestionStatus::Draft, 'difficulty' => $fixture['difficulty'], 'created_by' => $actor->getKey(), 'reviewed_by' => $actor->getKey()],
                );
                if ($question->versions()->exists()) {
                    continue;
                }

                $version = $createVersion->execute($question, $fixture['definition'], $actor->getKey());
                $version->forceFill(['status' => QuestionVersionStatus::Published, 'published_at' => now(), 'locked_at' => $fixture['revision_fixture'] ? now() : null])->save();

                if ($fixture['revision_fixture']) {
                    $revision = $fixture['definition'];
                    $revision['stem_html'] = '<p>Pilih kata yang paling dekat maknanya dengan <strong>cermat</strong>.</p>';
                    $revision['options'] = [
                        ['key' => 'A', 'body_html' => 'Teliti'],
                        ['key' => 'B', 'body_html' => 'Terburu-buru'],
                        ['key' => 'C', 'body_html' => 'Lengah'],
                        ['key' => 'D', 'body_html' => 'Bising'],
                    ];
                    $revision['correct_option'] = 'A';
                    $v2 = $createVersion->execute($question, $revision, $actor->getKey());
                    $v2->forceFill(['status' => QuestionVersionStatus::Published, 'published_at' => now()])->save();
                }

                $question->forceFill(['status' => QuestionStatus::Published])->save();
            }
        });
    }

    /**
     * @return list<array{category: string, type: QuestionType, difficulty: string, revision_fixture: bool, definition: array<string, mixed>}>
     */
    private function questions(): array
    {
        $choice = static fn (string $stem, array $options, string $correct, array $metadata = []): array => [
            'stem_html' => '<p>'.$stem.'</p>',
            'options' => collect($options)->map(fn (string $body, string $key): array => ['key' => $key, 'body_html' => $body])->values()->all(),
            'correct_option' => $correct,
            'renderer_metadata' => $metadata,
        ];

        return [
            ['category' => 'S1_VERBAL', 'type' => QuestionType::SingleChoice, 'difficulty' => 'easy', 'revision_fixture' => true, 'definition' => $choice('Pilih kata yang paling dekat maknanya dengan tekun.', ['A' => 'Rajin', 'B' => 'Ceroboh', 'C' => 'Ragu', 'D' => 'Lambat'], 'A')],
            ['category' => 'S1_VERBAL', 'type' => QuestionType::TriStateStatement, 'difficulty' => 'medium', 'revision_fixture' => false, 'definition' => ['stem_html' => '<p>Semua analis adalah pembaca. Sebagian pembaca adalah penulis. Maka sebagian analis pasti penulis.</p>', 'correct_value' => 'indeterminate', 'renderer_metadata' => ['labels' => ['Benar', 'Salah', 'Tidak dapat ditentukan']]]],
            ['category' => 'S1_NUMERICAL', 'type' => QuestionType::NumericInput, 'difficulty' => 'easy', 'revision_fixture' => false, 'definition' => ['stem_html' => '<p>Jika 18 dibagi 3 lalu ditambah 4, berapa hasilnya?</p>', 'correct_value' => 10, 'tolerance' => 0]],
            ['category' => 'S1_NUMERICAL', 'type' => QuestionType::SingleChoice, 'difficulty' => 'medium', 'revision_fixture' => false, 'definition' => $choice('Deret 4, 7, 10, 13 dilanjutkan dengan angka ...', ['A' => '14', 'B' => '15', 'C' => '16', 'D' => '17'], 'C')],
            ['category' => 'S1_DIGIT_SYMBOL', 'type' => QuestionType::ImageSingleChoice, 'difficulty' => 'medium', 'revision_fixture' => false, 'definition' => $choice('Kode ▲=2, ●=5, dan ■=7. Nilai ▲ + ■ adalah ...', ['A' => '7', 'B' => '9', 'C' => '10', 'D' => '12'], 'B', ['figure_kind' => 'symbol_key', 'symbols' => [['symbol' => 'triangle', 'value' => 2], ['symbol' => 'circle', 'value' => 5], ['symbol' => 'square', 'value' => 7]], 'alt' => 'Kunci simbol segitiga dua, lingkaran lima, persegi tujuh'])],
            ['category' => 'S1_DIAGRAMMATICAL', 'type' => QuestionType::ImageSingleChoice, 'difficulty' => 'medium', 'revision_fixture' => false, 'definition' => $choice('Pola bentuk berganti lingkaran, persegi, lingkaran. Bentuk berikutnya adalah ...', ['A' => 'Lingkaran', 'B' => 'Persegi', 'C' => 'Segitiga', 'D' => 'Bintang'], 'B', ['figure_kind' => 'shape_sequence', 'sequence' => ['circle', 'square', 'circle'], 'alt' => 'Urutan lingkaran, persegi, lingkaran'])],
            ['category' => 'S2_TPU', 'type' => QuestionType::SingleChoice, 'difficulty' => 'medium', 'revision_fixture' => false, 'definition' => $choice('Kebijakan yang baik dievaluasi terutama berdasarkan ...', ['A' => 'Warna dokumen', 'B' => 'Dampak dan tujuan terukur', 'C' => 'Jumlah halaman', 'D' => 'Nama pembuat'], 'B')],
            ['category' => 'S2_TPK', 'type' => QuestionType::SingleChoice, 'difficulty' => 'medium', 'revision_fixture' => false, 'definition' => $choice('Saat menerima dua tugas mendesak, langkah awal paling tepat adalah ...', ['A' => 'Mengabaikan keduanya', 'B' => 'Menilai prioritas dan tenggat', 'C' => 'Memilih yang termudah saja', 'D' => 'Menunggu tanpa komunikasi'], 'B')],
            ['category' => 'S2_TBI_STRUCTURE', 'type' => QuestionType::SingleChoice, 'difficulty' => 'medium', 'revision_fixture' => false, 'definition' => $choice('Choose the grammatically correct sentence.', ['A' => 'She work every day.', 'B' => 'She works every day.', 'C' => 'She working every day.', 'D' => 'She worked every day now.'], 'B')],
            ['category' => 'S2_TBI_WRITTEN', 'type' => QuestionType::SingleChoice, 'difficulty' => 'medium', 'revision_fixture' => false, 'definition' => $choice('Select the underlined idea that should be revised: The reports was reviewed yesterday.', ['A' => 'The', 'B' => 'reports', 'C' => 'was', 'D' => 'yesterday'], 'C')],
            ['category' => 'S2_TBI_READING', 'type' => QuestionType::PassageSingleChoice, 'difficulty' => 'medium', 'revision_fixture' => false, 'definition' => $choice('A small library extended its opening hours after surveying visitors. Why were the hours extended?', ['A' => 'A visitor survey', 'B' => 'A building repair', 'C' => 'A book donation', 'D' => 'A staff holiday'], 'A', ['passage' => 'A small library extended its opening hours after surveying visitors. Most respondents needed access after work.'])],
            ['category' => 'S3_SPEED', 'type' => QuestionType::SpeedItem, 'difficulty' => 'easy', 'revision_fixture' => false, 'definition' => $choice('Pilih hasil 6 × 7.', ['A' => '36', 'B' => '40', 'C' => '42', 'D' => '48'], 'C', ['time_hint_seconds' => 8])],
        ];
    }
}
