<?php

namespace Database\Seeders;

use App\Actions\Exam\StartExamAttempt;
use App\Actions\Ranking\RebuildExamLeaderboard;
use App\Actions\Ranking\RebuildSeasonLeaderboard;
use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptSubtestStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\QuestionReportIssueType;
use App\Enums\QuestionReportStatus;
use App\Enums\RankingSeasonStatus;
use App\Enums\RoleName;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptItem;
use App\Models\ExamPublication;
use App\Models\ExamSet;
use App\Models\Order;
use App\Models\Plan;
use App\Models\QuestionReport;
use App\Models\QuestionReportEvent;
use App\Models\QuestionVersion;
use App\Models\RankingSeason;
use App\Models\RankingSeasonExam;
use App\Models\Season;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\Demo\DemoEnvironmentGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

final class DemoScenarioSeeder extends Seeder
{
    public function run(
        DemoEnvironmentGuard $guard,
        StartExamAttempt $startAttempt,
        RebuildExamLeaderboard $rebuildExam,
        RebuildSeasonLeaderboard $rebuildSeason,
    ): void {
        $guard->assertCanSeed();
        $this->call([RecordingDemoSeeder::class, ExamBuilderDemoSeeder::class, BlogDemoSeeder::class]);

        $password = config('demo.password');
        if (! is_string($password) || mb_strlen($password) < 10) {
            throw new LogicException('DEMO_PASSWORD must contain at least 10 characters.');
        }

        $this->seedOrderHistory();
        $this->seedSupportTickets();
        $this->seedQuestionReports($startAttempt);
        [$publication, $rankingSeason] = $this->seedRankingRows($password);
        $rebuildExam->execute($publication);
        $rebuildSeason->execute($rankingSeason);
    }

    private function seedOrderHistory(): void
    {
        $member = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
        $plan = Plan::query()->where('code', 'COMPLETE')->firstOrFail();
        $price = $plan->prices()->where('status', 'active')->firstOrFail();
        $order = Order::query()->firstOrNew(['user_id' => $member->getKey(), 'idempotency_key' => 'demo-paid-complete']);
        $order->forceFill([
            'status' => OrderStatus::Paid,
            'currency' => 'IDR',
            'subtotal_minor' => $price->amount_minor,
            'discount_minor' => 0,
            'total_minor' => $price->amount_minor,
            'plan_snapshot' => ['code' => $plan->code, 'name' => $plan->name, 'duration_type' => $plan->duration_type->value, 'duration_value' => $plan->duration_value],
            'expires_at' => now()->subMonths(6)->addMinutes(30),
            'paid_at' => now()->subMonths(6),
        ])->save();
        $order->items()->updateOrCreate(
            ['item_type' => 'plan', 'item_id' => $plan->getKey()],
            ['name_snapshot' => $plan->name, 'quantity' => 1, 'unit_amount_minor' => $price->amount_minor, 'total_amount_minor' => $price->amount_minor, 'metadata' => ['plan_code' => $plan->code]],
        );
        $order->payments()->updateOrCreate(
            ['provider' => 'demo', 'provider_payment_id' => 'demo-paid-complete'],
            ['status' => PaymentStatus::Paid, 'amount_minor' => $price->amount_minor, 'currency' => 'IDR', 'checkout_reference' => 'demo-checkout-complete', 'provider_metadata' => ['fixture' => true], 'authorized_at' => now()->subMonths(6), 'paid_at' => now()->subMonths(6), 'refunded_minor' => 0],
        );
    }

    private function seedSupportTickets(): void
    {
        $member = User::query()->where('email', 'member.free@career.test')->firstOrFail();
        $cs = User::query()->where('email', 'cs@career.test')->firstOrFail();

        foreach ([
            ['01K3M9T7QK0000000000000901', 'account', 'Perlu bantuan memperbarui nomor WhatsApp', 'Nomor WhatsApp lama sudah tidak aktif dan saya ingin memastikan profil dapat diperbarui dengan aman.', 'open', null],
            ['01K3M9T7QK0000000000000902', 'learning', 'Rekaman kelas belum terlihat pada akun', 'Kelas sudah berakhir, tetapi rekaman yang disebutkan mentor belum tampak pada daftar rekaman saya.', 'in_progress', $cs->getKey()],
            ['01K3M9T7QK0000000000000903', 'transaction', 'Konfirmasi status order demo', 'Saya ingin memahami perbedaan status order pending dan paket aktif pada halaman transaksi demo.', 'resolved', $cs->getKey()],
        ] as [$publicId, $category, $subject, $message, $status, $assignee]) {
            SupportTicket::query()->updateOrCreate(
                ['public_id' => $publicId],
                [
                    'user_id' => $member->getKey(),
                    'assigned_to_user_id' => $assignee,
                    'category' => $category,
                    'subject' => $subject,
                    'message' => $message,
                    'status' => $status,
                    'priority' => 'normal',
                    'last_replied_at' => $assignee === null ? null : now()->subDay(),
                    'resolved_at' => $status === 'resolved' ? now()->subHours(12) : null,
                ],
            );
        }
    }

    private function seedQuestionReports(StartExamAttempt $startAttempt): void
    {
        $member = User::query()->where('email', 'member.free@career.test')->firstOrFail();
        $staff = User::query()->where('email', 'staff@career.test')->firstOrFail();
        $exam = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->firstOrFail();
        $attempt = ExamAttempt::query()->whereBelongsTo($member)->whereBelongsTo($exam)->oldest('attempt_no')->first();
        if (! $attempt instanceof ExamAttempt) {
            $attempt = $startAttempt->execute($member, $exam, $exam->subtests()->firstOrFail(), 'demo-report-attempt')->attempt;
        }

        $attempt->forceFill([
            'status' => ExamAttemptStatus::Submitted,
            'submitted_at' => now()->subDays(3),
            'final_score' => 75,
            'max_score' => 100,
            'normalized_score' => 75,
            'correct_count' => 3,
            'wrong_count' => 1,
            'unanswered_count' => max(0, $attempt->items()->count() - 4),
            'duration_ms' => 780000,
        ])->save();
        $attempt->subtests()->update([
            'status' => ExamAttemptSubtestStatus::Submitted->value,
            'finalized_at' => now()->subDays(3),
            'finalization_reason' => 'submitted',
            'duration_ms' => 195000,
        ]);

        $versionedQuestion = QuestionVersion::query()->whereHas('question.versions', fn ($query) => $query->whereNotNull('published_at'), '>=', 2)->with('question.versions')->oldest('version_no')->firstOrFail();
        $versions = $versionedQuestion->question->versions->sortBy('version_no')->values();
        $original = $versions->first();
        $replacement = $versions->last();
        if (! $original instanceof QuestionVersion || ! $replacement instanceof QuestionVersion) {
            throw new LogicException('Demo question version pair is missing.');
        }
        $versionedItem = $attempt->items()->whereIn('question_version_id', $versions->pluck('id'))->first();
        if ($versionedItem instanceof ExamAttemptItem && $versionedItem->question_version_id !== $original->getKey()) {
            DB::table('exam_attempt_items')->where('id', $versionedItem->getKey())->update(['question_version_id' => $original->getKey()]);
            $versionedItem->refresh();
        }

        $items = $attempt->items()->with('subtest.publicationSubtest')->limit(4)->get();
        foreach ([
            ['demo-report-open', QuestionReportStatus::Open, QuestionReportIssueType::AmbiguousQuestion, null, null, null],
            ['demo-report-triaged', QuestionReportStatus::UnderReview, QuestionReportIssueType::OptionProblem, $staff->getKey(), null, null],
            ['demo-report-resolved-fixed', QuestionReportStatus::Resolved, QuestionReportIssueType::SuspectedAnswerProblem, $staff->getKey(), 'fixed_new_version', $replacement->getKey()],
            ['demo-report-rejected', QuestionReportStatus::NoIssue, QuestionReportIssueType::Other, $staff->getKey(), 'no_issue_found', null],
        ] as $index => [$requestId, $status, $issue, $assignee, $resolutionCode, $replacementId]) {
            $item = $requestId === 'demo-report-resolved-fixed' ? $versionedItem : $items->get($index);
            if (! $item instanceof ExamAttemptItem) {
                throw new LogicException('Demo attempt requires at least four immutable items.');
            }
            $report = QuestionReport::query()->updateOrCreate(
                ['request_id' => $requestId],
                [
                    'user_id' => $member->getKey(),
                    'season_id' => $exam->season_id,
                    'stage_id' => $exam->stage_id,
                    'exam_set_id' => $exam->getKey(),
                    'exam_subtest_id' => $item->subtest->publicationSubtest->source_subtest_id,
                    'exam_attempt_id' => $attempt->getKey(),
                    'exam_attempt_item_id' => $item->getKey(),
                    'question_version_id' => $requestId === 'demo-report-resolved-fixed' ? $original->getKey() : $item->question_version_id,
                    'reason_text' => 'Fixture laporan sintetis untuk memverifikasi antrean dan konteks versi soal.',
                    'triage_issue_type' => $issue,
                    'status' => $status,
                    'assigned_to_user_id' => $assignee,
                    'resolution_code' => $resolutionCode,
                    'resolution_note' => $status->isOpen() ? null : 'Tindak lanjut fixture demo telah dicatat tanpa mengubah versi lama.',
                    'replacement_question_version_id' => $replacementId,
                    'reported_remaining_seconds' => 420,
                    'presentation_snapshot' => ['position' => $item->display_order, 'subtest' => $item->subtest->publicationSubtest->title],
                    'resolved_at' => $status->isOpen() ? null : now()->subDays(2),
                ],
            );
            QuestionReportEvent::query()->updateOrCreate(
                ['question_report_id' => $report->getKey(), 'event_type' => 'demo.fixture.created'],
                ['actor_user_id' => $status === QuestionReportStatus::Open ? $member->getKey() : $staff->getKey(), 'from_status' => null, 'to_status' => $status->value, 'notes' => 'Idempotent demo fixture.', 'request_id' => $requestId, 'created_at' => now()->subDays(2)],
            );
        }
    }

    /** @return array{ExamPublication, RankingSeason} */
    private function seedRankingRows(string $password): array
    {
        $exam = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->firstOrFail();
        $publication = $exam->currentPublication()->firstOrFail();
        $season = Season::query()->whereKey($publication->season_id)->firstOrFail();

        DB::transaction(function () use ($password, $exam, $publication): void {
            foreach (range(1, 30) as $number) {
                $email = 'ranking.member'.str_pad((string) $number, 2, '0', STR_PAD_LEFT).'@career.test';
                $user = User::query()->firstOrNew(['email' => $email]);
                $user->forceFill(['name' => 'Peserta Demo '.str_pad((string) $number, 2, '0', STR_PAD_LEFT), 'password' => Hash::make($password), 'email_verified_at' => now(), 'account_status' => 'active'])->save();
                $user->syncRoles([RoleName::Member->value]);
                $score = round(98 - intdiv($number - 1, 2) * 1.5, 3);
                $startedAt = now()->toImmutable()->subDays(10)->addMinutes($number * 5);
                ExamAttempt::query()->updateOrCreate(
                    ['exam_publication_id' => $publication->getKey(), 'user_id' => $user->getKey(), 'attempt_no' => 1],
                    [
                        'exam_set_id' => $exam->getKey(),
                        'status' => ExamAttemptStatus::Submitted,
                        'started_at' => $startedAt,
                        'expires_at' => $startedAt->addSeconds((int) $publication->duration_seconds),
                        'submitted_at' => $startedAt->addMinutes(28 + ($number % 4)),
                        'last_heartbeat_at' => $startedAt->addMinutes(28),
                        'final_score' => $score,
                        'max_score' => 100,
                        'normalized_score' => $score,
                        'correct_count' => (int) floor($score / 10),
                        'wrong_count' => 10 - (int) floor($score / 10),
                        'unanswered_count' => 0,
                        'duration_ms' => (28 + ($number % 4)) * 60000,
                        'scoring_version' => $publication->scoring_version,
                        'ranking_attempt_policy' => $publication->ranking_attempt_policy,
                        'ranking_eligible_snapshot' => true,
                        'result_visibility_snapshot' => $publication->result_visibility,
                        'review_visibility_snapshot' => $publication->review_visibility,
                        'general_instruction_version_id' => $publication->general_instruction_version_id,
                    ],
                );
            }
        });

        $rankingSeason = RankingSeason::query()->updateOrCreate(
            ['season_id' => $season->getKey(), 'name' => 'Ranking '.$season->name],
            ['starts_at' => $season->starts_at ?? now()->startOfYear(), 'ends_at' => $season->ends_at ?? now()->endOfYear(), 'status' => RankingSeasonStatus::Active, 'formula_version' => 'global_v1', 'published' => true],
        );
        RankingSeasonExam::query()->updateOrCreate(
            ['ranking_season_id' => $rankingSeason->getKey(), 'exam_publication_id' => $publication->getKey()],
            ['weight' => 1, 'configured_min_score' => 0, 'configured_max_score' => 100, 'included_at' => now()],
        );

        return [$publication, $rankingSeason];
    }
}
