<?php

namespace Database\Seeders;

use App\Actions\Exam\CreateExamInstructionVersion;
use App\Actions\Exam\PublishExamInstructionVersion;
use App\Actions\Exam\PublishExamSet;
use App\Enums\ExamAccessMode;
use App\Enums\ExamKind;
use App\Enums\ExamNavigationMode;
use App\Enums\ExamResultVisibility;
use App\Enums\ExamReviewVisibility;
use App\Enums\ExamSetStatus;
use App\Enums\RankingAttemptPolicy;
use App\Models\ExamInstructionVersion;
use App\Models\ExamSet;
use App\Models\Feature;
use App\Models\QuestionCategory;
use App\Models\Season;
use App\Models\Stage;
use App\Models\User;
use App\Support\Demo\DemoEnvironmentGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class ExamBuilderDemoSeeder extends Seeder
{
    public function run(
        DemoEnvironmentGuard $guard,
        CreateExamInstructionVersion $createInstruction,
        PublishExamInstructionVersion $publishInstruction,
        PublishExamSet $publishExam,
    ): void {
        $guard->assertCanSeed();
        $this->call(QuestionBankDemoSeeder::class);

        DB::transaction(function () use ($createInstruction, $publishInstruction, $publishExam): void {
            $season = Season::query()->where('is_default', true)->firstOrFail();
            $actor = User::query()->where('email', 'admin@career.test')->firstOrFail();
            $legacySample = ExamSet::query()->where('season_id', $season->getKey())->where('code', 'TRIAL_STAGE1_BOOSTER_01')->first();
            if ($legacySample !== null && ! ExamSet::query()->where('season_id', $season->getKey())->where('code', 'FREE_SAMPLE_STAGE1_BOOSTER_01')->exists()) {
                $legacySample->forceFill(['code' => 'FREE_SAMPLE_STAGE1_BOOSTER_01', 'slug' => 'free-sample-stage1-booster-01'])->save();
            }

            foreach ($this->definitions() as $code => $definition) {
                $stage = Stage::query()->whereBelongsTo($season)->where('code', $definition['stage'])->firstOrFail();
                $feature = $definition['feature'] === null ? null : Feature::query()->where('key', $definition['feature'])->firstOrFail();
                $exam = ExamSet::query()->firstOrNew(['season_id' => $season->getKey(), 'code' => $code]);
                $exam->fill([
                    'stage_id' => $stage->getKey(),
                    'required_feature_id' => $feature?->getKey(),
                    'title' => $definition['title'],
                    'slug' => str($code)->lower()->replace('_', '-')->toString(),
                    'summary' => $definition['summary'],
                    'exam_kind' => $definition['kind'],
                    'access_mode' => $feature === null ? ExamAccessMode::Free : ExamAccessMode::Entitled,
                    'duration_seconds' => count($definition['subtests']) * 600,
                    'max_attempts' => 3,
                    'ranking_attempt_policy' => $definition['ranking'],
                    'result_visibility' => ExamResultVisibility::AfterExam,
                    'review_visibility' => ExamReviewVisibility::AfterExam,
                    'shuffle_questions' => false,
                    'shuffle_options' => true,
                    'ranking_eligible' => $definition['ranking'] !== RankingAttemptPolicy::None,
                    'scoring_version' => 'demo-v1',
                    'created_by' => $actor->getKey(),
                ]);
                if (! $exam->exists) {
                    $exam->status = ExamSetStatus::Draft;
                }
                $exam->save();

                foreach ($definition['subtests'] as $order => $subtestDefinition) {
                    [$categoryCode, $navigation] = $subtestDefinition;
                    $category = QuestionCategory::query()->where('season_id', $season->getKey())->where('code', $categoryCode)->firstOrFail();
                    $questionVersions = [];
                    foreach ($category->questions()->get() as $question) {
                        $questionVersions[] = $question->versions()->whereNotNull('published_at')->latest('version_no')->firstOrFail();
                    }
                    $subtest = $exam->subtests()->updateOrCreate(
                        ['code' => $categoryCode],
                        ['category_id' => $category->getKey(), 'title' => $category->name, 'display_order' => $order + 1, 'duration_seconds' => 600, 'navigation_mode' => $navigation, 'question_limit' => count($questionVersions), 'is_required' => true],
                    );
                    foreach ($questionVersions as $itemOrder => $questionVersion) {
                        $subtest->items()->updateOrCreate(
                            ['question_version_id' => $questionVersion->getKey()],
                            ['exam_set_id' => $exam->getKey(), 'base_order' => $itemOrder + 1, 'points_correct' => 1, 'points_wrong' => 0, 'points_unanswered' => 0],
                        );
                    }
                }

                $general = ExamInstructionVersion::query()->where('exam_set_id', $exam->getKey())->whereNull('subtest_id')->whereNotNull('published_at')->first();
                if ($general === null) {
                    $general = $createInstruction->execute($exam, null, '<h2>Petunjuk umum</h2><p>Jawaban tersimpan setelah server mengonfirmasi. Timer mengikuti waktu server dan hasil mengikuti kebijakan tryout.</p>', $actor);
                    $publishInstruction->execute($general, $actor);
                }
                foreach ($exam->subtests()->get() as $subtest) {
                    if (! $subtest->instructions()->whereNotNull('published_at')->exists()) {
                        $instruction = $createInstruction->execute($exam, $subtest, '<h2>Petunjuk '.$subtest->title.'</h2><p>Baca setiap soal dengan teliti. Ikuti aturan navigasi yang ditampilkan sebelum mulai.</p>', $actor);
                        $publishInstruction->execute($instruction, $actor);
                    }
                }

                $currentPublication = $exam->currentPublication()->first();
                if ($currentPublication === null
                    || $currentPublication->code !== $exam->code
                    || $currentPublication->access_mode !== $exam->access_mode
                    || $currentPublication->required_feature_id !== $exam->required_feature_id) {
                    $publishExam->execute($exam->fresh(), $actor);
                }
            }
        });
    }

    /**
     * @return array<string, array{stage: string, title: string, summary: string, kind: ExamKind, feature: string|null, ranking: RankingAttemptPolicy, subtests: list<array{string, ExamNavigationMode}>}>
     */
    private function definitions(): array
    {
        return [
            'FREE_STAGE1_TRYOUT_01' => ['stage' => 'STAGE_1', 'title' => 'Tryout Gratis Tahap 1', 'summary' => 'Empat subtest sintetis untuk mengenal alur tryout.', 'kind' => ExamKind::Tryout, 'feature' => null, 'ranking' => RankingAttemptPolicy::FirstValid, 'subtests' => [['S1_VERBAL', ExamNavigationMode::SequentialAnswerRequired], ['S1_NUMERICAL', ExamNavigationMode::SequentialNoBacktrack], ['S1_DIGIT_SYMBOL', ExamNavigationMode::Free], ['S1_DIAGRAMMATICAL', ExamNavigationMode::Free]]],
            'PREMIUM_STAGE1_TRYOUT_01' => ['stage' => 'STAGE_1', 'title' => 'Tryout Premium Tahap 1', 'summary' => 'Simulasi premium Tahap 1.', 'kind' => ExamKind::Tryout, 'feature' => 'stage.1.tryout.execute', 'ranking' => RankingAttemptPolicy::FirstValid, 'subtests' => [['S1_VERBAL', ExamNavigationMode::SequentialAnswerRequired], ['S1_NUMERICAL', ExamNavigationMode::SequentialNoBacktrack], ['S1_DIGIT_SYMBOL', ExamNavigationMode::Free], ['S1_DIAGRAMMATICAL', ExamNavigationMode::Free]]],
            'PREMIUM_STAGE2_TRYOUT_01' => ['stage' => 'STAGE_2', 'title' => 'Tryout Premium Tahap 2', 'summary' => 'Simulasi TPU, TPK, dan TBI.', 'kind' => ExamKind::Tryout, 'feature' => 'stage.2.tryout.execute', 'ranking' => RankingAttemptPolicy::FirstValid, 'subtests' => [['S2_TPU', ExamNavigationMode::Free], ['S2_TPK', ExamNavigationMode::Free], ['S2_TBI_STRUCTURE', ExamNavigationMode::Free], ['S2_TBI_WRITTEN', ExamNavigationMode::Free], ['S2_TBI_READING', ExamNavigationMode::Free]]],
            'FREE_SAMPLE_STAGE1_BOOSTER_01' => ['stage' => 'STAGE_1', 'title' => 'Soal Contoh Booster Tahap 1', 'summary' => 'Latihan singkat gratis untuk Member Free tanpa subscription berbatas hari.', 'kind' => ExamKind::Booster, 'feature' => null, 'ranking' => RankingAttemptPolicy::None, 'subtests' => [['S1_NUMERICAL', ExamNavigationMode::SequentialNoBacktrack]]],
            'BOOSTER_STAGE3_SPEED_01' => ['stage' => 'STAGE_3', 'title' => 'Booster Kecepatan Tahap 3', 'summary' => 'Latihan cepat dengan akses entitlement.', 'kind' => ExamKind::Booster, 'feature' => 'stage.3.booster.execute', 'ranking' => RankingAttemptPolicy::None, 'subtests' => [['S3_SPEED', ExamNavigationMode::SequentialNoBacktrack]]],
        ];
    }
}
