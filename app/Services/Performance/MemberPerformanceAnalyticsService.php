<?php

namespace App\Services\Performance;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamKind;
use App\Models\ExamAttempt;
use App\Models\RankingSeason;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Support\Collection;

final class MemberPerformanceAnalyticsService
{
    /**
     * @return array{summary: array{completed_attempts: int, average_score: float, cohort_average_score: float, score_delta: float, average_duration_seconds: int, cohort_average_duration_seconds: int, duration_delta_seconds: int}, series: array{labels: list<string>, score: list<float>, average_score: list<float>, duration_seconds: list<int>, average_duration_seconds: list<int>}, empty: bool}
     */
    public function forMember(User $user, RankingSeason $rankingSeason, ?Stage $stage, ExamKind $kind): array
    {
        $attempts = ExamAttempt::query()
            ->select(['id', 'exam_publication_id', 'normalized_score', 'duration_ms', 'submitted_at'])
            ->whereBelongsTo($user)
            ->whereNull('invalidated_at')
            ->whereIn('status', [ExamAttemptStatus::Submitted, ExamAttemptStatus::FinishedEarly, ExamAttemptStatus::AutoSubmitted])
            ->whereHas('publication', function ($query) use ($rankingSeason, $stage, $kind): void {
                $query->where('season_id', $rankingSeason->season_id)->where('exam_kind', $kind->value);
                if ($stage instanceof Stage) {
                    $query->where('stage_id', $stage->getKey());
                }
            })
            ->with('publication:id,title')
            ->latest('submitted_at')
            ->limit(12)
            ->get()
            ->sortBy('submitted_at')
            ->values();

        if ($attempts->isEmpty()) {
            return $this->fromRows([]);
        }

        $publicationIds = $attempts->pluck('exam_publication_id')->unique()->values();
        $averages = ExamAttempt::query()
            ->selectRaw('exam_publication_id, AVG(normalized_score) AS average_score, AVG(duration_ms) AS average_duration_ms')
            ->whereIn('exam_publication_id', $publicationIds)
            ->whereNull('invalidated_at')
            ->whereIn('status', [ExamAttemptStatus::Submitted, ExamAttemptStatus::FinishedEarly, ExamAttemptStatus::AutoSubmitted])
            ->groupBy('exam_publication_id')
            ->get()
            ->mapWithKeys(function (ExamAttempt $row): array {
                $attributes = $row->getAttributes();

                return [(int) $attributes['exam_publication_id'] => [
                    'average_score' => (float) $attributes['average_score'],
                    'average_duration_ms' => (float) $attributes['average_duration_ms'],
                ]];
            });

        /** @var list<array{label: string, score: float, average_score: float, duration_seconds: int, average_duration_seconds: int}> $rows */
        $rows = $attempts->map(function (ExamAttempt $attempt) use ($averages): array {
            $average = $averages->get($attempt->exam_publication_id);

            return [
                'label' => (string) $attempt->publication->title,
                'score' => (float) $attempt->normalized_score,
                'average_score' => $average['average_score'] ?? 0.0,
                'duration_seconds' => (int) round(((int) $attempt->duration_ms) / 1000),
                'average_duration_seconds' => (int) round(($average['average_duration_ms'] ?? 0.0) / 1000),
            ];
        })->all();

        return $this->fromRows($rows);
    }

    /**
     * @param  list<array{label: string, score: float|int, average_score: float|int, duration_seconds: int, average_duration_seconds: int}>  $rows
     * @return array{summary: array{completed_attempts: int, average_score: float, cohort_average_score: float, score_delta: float, average_duration_seconds: int, cohort_average_duration_seconds: int, duration_delta_seconds: int}, series: array{labels: list<string>, score: list<float>, average_score: list<float>, duration_seconds: list<int>, average_duration_seconds: list<int>}, empty: bool}
     */
    public function fromRows(array $rows): array
    {
        /** @var Collection<int, array{label: string, score: float|int, average_score: float|int, duration_seconds: int, average_duration_seconds: int}> $collection */
        $collection = collect($rows);
        $count = $collection->count();
        $averageScore = $count > 0 ? round((float) $collection->avg('score'), 1) : 0.0;
        $cohortAverageScore = $count > 0 ? round((float) $collection->avg('average_score'), 1) : 0.0;
        $averageDuration = $count > 0 ? (int) round((float) $collection->avg('duration_seconds')) : 0;
        $cohortAverageDuration = $count > 0 ? (int) round((float) $collection->avg('average_duration_seconds')) : 0;

        return [
            'summary' => [
                'completed_attempts' => $count,
                'average_score' => $averageScore,
                'cohort_average_score' => $cohortAverageScore,
                'score_delta' => round($averageScore - $cohortAverageScore, 1),
                'average_duration_seconds' => $averageDuration,
                'cohort_average_duration_seconds' => $cohortAverageDuration,
                'duration_delta_seconds' => $averageDuration - $cohortAverageDuration,
            ],
            'series' => [
                'labels' => $collection->pluck('label')->values()->all(),
                'score' => $collection->pluck('score')->map(fn (float|int $value): float => (float) $value)->values()->all(),
                'average_score' => $collection->pluck('average_score')->map(fn (float|int $value): float => (float) $value)->values()->all(),
                'duration_seconds' => $collection->pluck('duration_seconds')->values()->all(),
                'average_duration_seconds' => $collection->pluck('average_duration_seconds')->values()->all(),
            ],
            'empty' => $count === 0,
        ];
    }
}
