<?php

use App\Console\Commands\DemoSeedCommand;
use App\Enums\LeaderboardScopeType;
use App\Enums\QuestionReportStatus;
use App\Models\BlogPost;
use App\Models\ExamPublication;
use App\Models\ExamSet;
use App\Models\LeaderboardEntry;
use App\Models\LiveClass;
use App\Models\Order;
use App\Models\QuestionReport;
use App\Models\RankingSeason;
use App\Models\User;
use App\Models\VideoLesson;
use App\Services\Exam\MemberExamAccessService;
use Database\Seeders\DemoScenarioSeeder;

beforeEach(function () {
    if (filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL)) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        $this->artisan('migrate:fresh')->assertExitCode(0);
    }
});

it('seeds the complete demo matrix twice without duplicate scenario rows', function () {
    $this->artisan('demo:seed')->expectsOutputToContain('Password comes from DEMO_PASSWORD and is never printed.')->assertSuccessful();
    $counts = [
        'users' => User::query()->count(),
        'reports' => QuestionReport::query()->count(),
        'ranking' => LeaderboardEntry::query()->count(),
        'classes' => LiveClass::query()->count(),
        'recordings' => VideoLesson::query()->count(),
        'blogs' => BlogPost::query()->count(),
        'orders' => Order::query()->count(),
    ];
    $this->artisan('demo:seed')->assertSuccessful();
    $sample = User::query()->where('email', 'member.sample@career.test')->firstOrFail();
    $samplePublication = ExamPublication::query()->where('code', 'FREE_SAMPLE_STAGE1_BOOSTER_01')->latest('revision_no')->firstOrFail();

    expect(User::query()->whereIn('email', DemoSeedCommand::personaEmails())->count())->toBe(14)
        ->and(User::query()->where('email', 'like', 'ranking.member%@career.test')->count())->toBe(30)
        ->and(QuestionReport::query()->pluck('status')->map(fn (QuestionReportStatus $status): string => $status->value)->all())->toContain('open', 'under_review', 'resolved', 'no_issue')
        ->and(LeaderboardEntry::query()->where('scope_type', LeaderboardScopeType::Exam)->count())->toBeGreaterThanOrEqual(30)
        ->and(LeaderboardEntry::query()->where('scope_type', LeaderboardScopeType::Season)->count())->toBeGreaterThanOrEqual(30)
        ->and(RankingSeason::query()->where('published', true)->count())->toBe(1)
        ->and(ExamSet::query()->where('code', 'FREE_SAMPLE_STAGE1_BOOSTER_01')->exists())->toBeTrue()
        ->and(app(MemberExamAccessService::class)->allowed($sample, $samplePublication))->toBeTrue()
        ->and(VideoLesson::query()->where('title', 'Rekaman Contoh Gratis')->where('is_free', true)->exists())->toBeTrue()
        ->and(BlogPost::query()->where('slug', 'menyusun-ritme-belajar-yang-konsisten')->exists())->toBeTrue()
        ->and(Order::query()->where('idempotency_key', 'demo-paid-complete')->exists())->toBeTrue()
        ->and(User::query()->count())->toBe($counts['users'])
        ->and(QuestionReport::query()->count())->toBe($counts['reports'])
        ->and(LeaderboardEntry::query()->count())->toBe($counts['ranking'])
        ->and(LiveClass::query()->count())->toBe($counts['classes'])
        ->and(VideoLesson::query()->count())->toBe($counts['recordings'])
        ->and(BlogPost::query()->count())->toBe($counts['blogs'])
        ->and(Order::query()->count())->toBe($counts['orders']);
})->skip(fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL), 'Requires the configured PostgreSQL test database.');

it('pins an old attempt to v1 and resolves its report through immutable v2', function () {
    $this->seed(DemoScenarioSeeder::class);
    $report = QuestionReport::query()->where('request_id', 'demo-report-resolved-fixed')->with(['attemptItem', 'questionVersion', 'replacementVersion'])->firstOrFail();

    expect($report->attemptItem->question_version_id)->toBe($report->question_version_id)
        ->and($report->questionVersion->version_no)->toBe(1)
        ->and($report->replacementVersion->version_no)->toBe(2)
        ->and($report->replacementVersion->getKey())->not->toBe($report->questionVersion->getKey());
})->skip(fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL), 'Requires the configured PostgreSQL test database.');
