<?php

namespace App\Services\Exam;

use App\Data\Exam\ExamCatalogCard;
use App\Data\Exam\ExamDetail;
use App\Data\Exam\ExamSubtestCard;
use App\Enums\ExamResultVisibility;
use App\Enums\ExamSetStatus;
use App\Enums\RankingAttemptPolicy;
use App\Models\ExamPublication;
use App\Models\ExamSet;
use App\Models\Season;
use App\Models\User;
use App\Support\Content\HtmlContentSanitizer;

final readonly class MemberExamCatalog
{
    public function __construct(private MemberExamAccessService $access, private HtmlContentSanitizer $sanitizer) {}

    /** @return list<ExamCatalogCard> */
    public function cards(User $user, Season $season): array
    {
        return ExamSet::query()->where('season_id', $season->getKey())->where('status', ExamSetStatus::Published)->where('current_revision', '>', 0)
            ->with(['stage', 'currentPublication.requiredFeature', 'currentPublication.subtests'])
            ->orderBy('id')->get()->map(function (ExamSet $exam) use ($user): ?ExamCatalogCard {
                $publication = $exam->currentPublication;
                if (! $publication instanceof ExamPublication || ! $this->visibleNow($publication)) {
                    return null;
                }
                $allowed = $this->access->allowed($user, $publication);

                return new ExamCatalogCard(
                    publicId: (string) $exam->public_id,
                    title: (string) $publication->title,
                    summary: (string) ($publication->summary ?? ''),
                    stageName: (string) $exam->stage->name,
                    kind: $publication->exam_kind->value,
                    accessState: $allowed ? ($publication->access_mode->value === 'free' ? 'available_free' : 'available_entitled') : 'locked_subscription',
                    accessLabel: $allowed ? ($publication->access_mode->value === 'free' ? 'Gratis' : 'Termasuk paketmu') : 'Perlu paket',
                    ctaLabel: $allowed ? 'Pilih subtest' : 'Beli paket',
                    ctaUrl: $allowed ? route('member.exams.show', $exam) : route('member.packages.index'),
                    subtestCount: $publication->subtests->count(),
                    durationMinutes: (int) ceil($publication->duration_seconds / 60),
                    maxAttempts: $publication->max_attempts === null ? null : (int) $publication->max_attempts,
                    rankingLabel: $this->rankingLabel($publication->ranking_attempt_policy),
                    categories: $publication->subtests->pluck('title')->map(fn (mixed $title): string => (string) $title)->all(),
                );
            })->filter()->values()->all();
    }

    public function detail(User $user, ExamSet $exam): ?ExamDetail
    {
        $exam->loadMissing(['stage', 'currentPublication.requiredFeature', 'currentPublication.generalInstruction', 'currentPublication.subtests.items', 'currentPublication.subtests.sourceSubtest']);
        $publication = $exam->currentPublication;
        if (! $publication instanceof ExamPublication || ! $this->visibleNow($publication) || ! $this->access->allowed($user, $publication)) {
            return null;
        }

        $publication->subtests->load('items');
        $instructionIds = $publication->subtests->pluck('instruction_version_id');
        $instructions = $exam->instructions()->whereIn('id', $instructionIds)->get()->keyBy('id');
        $subtests = $publication->subtests->map(function ($subtest) use ($instructions): ExamSubtestCard {
            $instruction = $instructions->get($subtest->instruction_version_id);

            return new ExamSubtestCard((string) $subtest->sourceSubtest->public_id, (string) $subtest->code, (string) $subtest->title, (int) $subtest->display_order, $subtest->items->count(), (int) ceil($subtest->duration_seconds / 60), $subtest->navigation_mode->value, $this->navigationLabel($subtest->navigation_mode->value), (string) $instruction?->public_id, $this->sanitizer->sanitize((string) $instruction?->content_html));
        })->values()->all();

        return new ExamDetail((string) $exam->public_id, (string) $publication->title, (string) ($publication->summary ?? ''), (string) $exam->stage->name, (int) ceil($publication->duration_seconds / 60), $publication->max_attempts === null ? null : (int) $publication->max_attempts, $this->rankingLabel($publication->ranking_attempt_policy), $this->resultLabel($publication->result_visibility), (string) $publication->generalInstruction->public_id, $this->sanitizer->sanitize((string) $publication->generalInstruction->content_html), $subtests);
    }

    private function visibleNow(ExamPublication $publication): bool
    {
        return ($publication->available_from === null || $publication->available_from <= now()) && ($publication->available_until === null || $publication->available_until > now());
    }

    private function rankingLabel(RankingAttemptPolicy $policy): string
    {
        return match ($policy) {
            RankingAttemptPolicy::FirstValid => 'Peringkat memakai attempt valid pertama', RankingAttemptPolicy::BestValid => 'Peringkat memakai attempt valid terbaik', RankingAttemptPolicy::LatestValid => 'Peringkat memakai attempt valid terbaru', RankingAttemptPolicy::None => 'Tidak memengaruhi peringkat'
        };
    }

    private function resultLabel(ExamResultVisibility $visibility): string
    {
        return match ($visibility) {
            ExamResultVisibility::AfterSubtest => 'Hasil tampil setelah subtest', ExamResultVisibility::AfterExam => 'Hasil tampil setelah semua subtest wajib selesai', ExamResultVisibility::AfterWindow => 'Hasil tampil setelah periode tryout berakhir'
        };
    }

    private function navigationLabel(string $mode): string
    {
        return match ($mode) {
            'sequential_answer_required' => 'Berurutan · jawab sebelum lanjut', 'sequential_no_backtrack' => 'Berurutan · tidak dapat kembali', default => 'Navigasi bebas'
        };
    }
}
