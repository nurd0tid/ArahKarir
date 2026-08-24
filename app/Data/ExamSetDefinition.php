<?php

namespace App\Data;

use App\Enums\ExamAccessMode;
use App\Enums\ExamKind;
use App\Enums\ExamResultVisibility;
use App\Enums\ExamReviewVisibility;
use App\Enums\RankingAttemptPolicy;
use App\Models\Feature;
use App\Models\Season;
use App\Models\Stage;
use Carbon\CarbonImmutable;

final readonly class ExamSetDefinition
{
    public function __construct(
        public Season $season,
        public Stage $stage,
        public ?Feature $requiredFeature,
        public string $code,
        public string $title,
        public string $slug,
        public ?string $summary,
        public ExamKind $kind,
        public ExamAccessMode $accessMode,
        public int $durationSeconds,
        public ?CarbonImmutable $availableFrom,
        public ?CarbonImmutable $availableUntil,
        public ?int $maxAttempts,
        public RankingAttemptPolicy $rankingAttemptPolicy,
        public ExamResultVisibility $resultVisibility,
        public ExamReviewVisibility $reviewVisibility,
        public bool $shuffleQuestions,
        public bool $shuffleOptions,
        public bool $rankingEligible,
        public string $scoringVersion,
    ) {}
}
