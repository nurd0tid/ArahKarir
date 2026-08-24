<?php

namespace App\Jobs;

use App\Actions\Ranking\RebuildExamLeaderboard;
use App\Actions\Ranking\RebuildSeasonLeaderboard;
use App\Models\ExamAttempt;
use App\Models\RankingSeason;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class RefreshLeaderboardsForAttempt implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [5, 15, 60, 180];

    public function __construct(public string $attemptPublicId)
    {
        $this->onQueue('ranking');
    }

    public function handle(RebuildExamLeaderboard $exams, RebuildSeasonLeaderboard $seasons): void
    {
        $attempt = ExamAttempt::query()->where('public_id', $this->attemptPublicId)->with('publication')->firstOrFail();
        $exams->execute($attempt->publication);

        RankingSeason::query()
            ->whereHas('exams', fn ($query) => $query->where('exam_publication_id', $attempt->exam_publication_id))
            ->each(fn (RankingSeason $season) => $seasons->execute($season));
    }
}
