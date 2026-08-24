<?php

use App\Actions\Exam\CreateQuestionReport;
use App\Actions\Exam\FinalizeExamAttempt;
use App\Actions\Exam\RegradeExamAttempt;
use App\Actions\Exam\ResolveQuestionReportWithVersion;
use App\Actions\Exam\SaveExamAnswer;
use App\Actions\Exam\StartExamAttempt;
use App\Enums\ExamFinalizationReason;
use App\Exceptions\QuestionReportException;
use App\Models\ExamRegradeRun;
use App\Models\ExamSet;
use App\Models\QuestionOption;
use App\Models\User;
use Database\Seeders\ExamBuilderDemoSeeder;
use Laravel\Sanctum\Sanctum;

function questionReportDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (questionReportDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        config()->set('commerce.entitlement_cache_store', 'array');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(ExamBuilderDemoSeeder::class);
    }
});

/** @return array{User, mixed, mixed} */
function activeReportContext(): array
{
    $member = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $exam = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->firstOrFail();
    $subtest = $exam->subtests()->where('code', 'S1_VERBAL')->firstOrFail();
    $attempt = app(StartExamAttempt::class)->execute($member, $exam, $subtest)->attempt;

    return [$member, $attempt, $attempt->subtests()->where('status', 'active')->firstOrFail()->items()->firstOrFail()];
}

it('persists exact server resolved item version without changing timer and rejects duplicate', function () {
    [$member, $attempt, $item] = activeReportContext();
    $before = $attempt->expires_at;
    $report = app(CreateQuestionReport::class)->execute($member, $attempt, $item->public_id, '<b>Opsi jawaban ini tampak tidak jelas.</b>');
    expect($report->exam_attempt_item_id)->toBe($item->getKey())->and($report->question_version_id)->toBe($item->question_version_id)
        ->and($report->reason_text)->toBe('Opsi jawaban ini tampak tidak jelas.')
        ->and($report->reported_remaining_seconds)->toBeInt()->toBeGreaterThan(0)
        ->and($attempt->fresh()->expires_at->equalTo($before))->toBeTrue();
    expect(fn () => app(CreateQuestionReport::class)->execute($member, $attempt, $item->public_id, 'Laporan duplikat untuk item yang sama.'))->toThrow(QuestionReportException::class, 'sudah memiliki laporan aktif');
})->skip(fn (): bool => ! questionReportDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('returns canonical API validation success duplicate and opaque token errors', function () {
    [$member, $attempt, $item] = activeReportContext();
    Sanctum::actingAs($member);
    $this->postJson(route('api.v1.exam-attempts.question-reports.store', $attempt), ['question_token' => $item->public_id, 'reason' => 'pendek'])->assertUnprocessable()->assertJsonPath('code', 'QUESTION_REPORT_VALIDATION_FAILED');
    $this->postJson(route('api.v1.exam-attempts.question-reports.store', $attempt), ['question_token' => '01K3M9T7QK0000000000009999', 'reason' => 'Token ini tidak menunjuk soal aktif.'])->assertNotFound()->assertJsonPath('code', 'QUESTION_REPORT_NOT_FOUND');
    $this->postJson(route('api.v1.exam-attempts.question-reports.store', $attempt), ['question_token' => $item->public_id, 'reason' => 'Teks opsi pada soal ini tampak bermasalah.'])->assertCreated()->assertJsonPath('code', 'QUESTION_REPORT_CREATED');
    $this->postJson(route('api.v1.exam-attempts.question-reports.store', $attempt), ['question_token' => $item->public_id, 'reason' => 'Saya mengirim laporan yang sama sekali lagi.'])->assertConflict()->assertJsonPath('code', 'QUESTION_REPORT_ALREADY_OPEN');
})->skip(fn (): bool => ! questionReportDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('creates a new version for resolution and keeps used version immutable', function () {
    [$member, $attempt, $item] = activeReportContext();
    $report = app(CreateQuestionReport::class)->execute($member, $attempt, $item->public_id, 'Kunci atau pilihan perlu ditinjau ulang.');
    $admin = User::query()->where('email', 'admin@career.test')->firstOrFail();
    $old = $item->questionVersion()->firstOrFail();
    $resolved = app(ResolveQuestionReportWithVersion::class)->execute($admin, $report, ['stem_html' => '<p>Pilih makna cermat.</p>', 'options' => [['key' => 'A', 'body_html' => 'Teliti'], ['key' => 'B', 'body_html' => 'Lengah']], 'correct_option' => 'B'], 'Dibuat versi pengganti dengan opsi yang dikoreksi.');
    expect($resolved->replacement_question_version_id)->not->toBe($old->getKey())->and($resolved->replacementVersion->question_id)->toBe($old->question_id)->and($item->fresh()->question_version_id)->toBe($old->getKey());
})->skip(fn (): bool => ! questionReportDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('regrades only through privileged audited idempotent pathway', function () {
    [$member, $attempt, $item] = activeReportContext();
    $option = QuestionOption::query()->where('question_version_id', $item->question_version_id)->where('option_key', 'A')->firstOrFail();
    app(SaveExamAnswer::class)->execute($member, $attempt, $item, $option->public_id, 1);
    $report = app(CreateQuestionReport::class)->execute($member, $attempt, $item->public_id, 'Jawaban benar diduga bukan opsi yang tersimpan.');
    app(FinalizeExamAttempt::class)->execute($member, $attempt, ExamFinalizationReason::Submitted);
    $admin = User::query()->where('email', 'admin@career.test')->firstOrFail();
    app(ResolveQuestionReportWithVersion::class)->execute($admin, $report, ['stem_html' => '<p>Pilih makna cermat.</p>', 'options' => [['key' => 'A', 'body_html' => 'Teliti'], ['key' => 'B', 'body_html' => 'Lengah']], 'correct_option' => 'B'], 'Kunci direvisi melalui replacement version.');
    $run = app(RegradeExamAttempt::class)->execute($admin, $report->fresh(), 'Regrade eksplisit karena koreksi kunci.');
    $again = app(RegradeExamAttempt::class)->execute($admin, $report->fresh(), 'Regrade eksplisit karena koreksi kunci.');
    expect($run->old_score)->not->toBe($run->new_score)->and($again->is($run))->toBeTrue()->and(ExamRegradeRun::query()->count())->toBe(1);
})->skip(fn (): bool => ! questionReportDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('keeps CS away from admin detail and answer key permission', function () {
    $cs = User::query()->where('email', 'cs@career.test')->firstOrFail();
    $admin = User::query()->where('email', 'admin@career.test')->firstOrFail();
    expect($cs->can('question_reports.read'))->toBeFalse()->and($cs->can('questions.answer_key.read'))->toBeFalse()->and($admin->can('questions.answer_key.read'))->toBeTrue();
})->skip(fn (): bool => ! questionReportDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
