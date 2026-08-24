<?php

namespace App\Http\Controllers\Ui;

use App\Enums\QuestionReportIssueType;
use App\Enums\QuestionReportStatus;
use App\Enums\QuestionType;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\ExamSet;
use App\Models\ExamSubtest;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\QuestionReportEvent;
use App\Models\QuestionVersion;
use App\Models\Season;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

final class QuestionReportPreviewController extends Controller
{
    public function index(): View
    {
        $records = collect(range(1, 9))->map(fn (int $index): QuestionReport => $this->report($index));
        $page = max(1, request()->integer('page', 1));
        $reports = new LengthAwarePaginator($records->forPage($page, 5)->values(), $records->count(), 5, $page, ['path' => url()->current(), 'query' => request()->query()]);

        return view('admin.question-reports.index', ['title' => 'Question Reports', 'reports' => $reports, 'statuses' => QuestionReportStatus::cases(), 'issueTypes' => QuestionReportIssueType::cases(), 'navigationRole' => RoleName::Superadmin]);
    }

    public function show(bool $supportSafe = false): View
    {
        $report = $this->report(1);
        $question = new Question(['question_type' => QuestionType::SingleChoice]);
        $version = $report->questionVersion;
        $version->setRelation('question', $question);
        $version->setRelation('options', new Collection);
        $event = new QuestionReportEvent(['event_type' => 'report.created', 'to_status' => 'open', 'notes' => null, 'created_at' => now()->subMinutes(23)]);
        $event->setRelation('actor', $report->reporter);
        $report->setRelation('events', new Collection([$event]));
        $report->setRelation('replacementVersion', null);

        return view('admin.question-reports.show', [
            'title' => 'Detail Question Report', 'report' => $report,
            'questionPayload' => ['id' => $version->public_id, 'type' => 'single_choice', 'stem_html' => '<p>Pilih kata yang paling dekat maknanya dengan <strong>cermat</strong>.</p>', 'renderer_metadata' => [], 'options' => [['id' => '01K3M9T7QK0000000000001201', 'key' => 'A', 'body_html' => 'Teliti'], ['id' => '01K3M9T7QK0000000000001202', 'key' => 'B', 'body_html' => 'Lengah']]],
            'answerKey' => $supportSafe ? null : ['option_key' => 'A'], 'issueTypes' => QuestionReportIssueType::cases(), 'statuses' => [QuestionReportStatus::UnderReview, QuestionReportStatus::NeedsContentFix, QuestionReportStatus::NoIssue, QuestionReportStatus::Closed],
            'navigationRole' => $supportSafe ? RoleName::CustomerService : RoleName::Superadmin,
        ]);
    }

    private function report(int $index): QuestionReport
    {
        $report = new QuestionReport(['reason_text' => 'Pilihan jawaban dan rumusan soal perlu ditinjau karena dapat menimbulkan dua interpretasi.', 'status' => $index % 3 === 0 ? QuestionReportStatus::UnderReview : QuestionReportStatus::Open, 'triage_issue_type' => $index % 2 === 0 ? QuestionReportIssueType::AmbiguousQuestion : null, 'reported_remaining_seconds' => 487, 'presentation_snapshot' => ['position' => $index]]);
        $report->forceFill(['id' => $index, 'public_id' => '01K3M9T7QK000000000000'.str_pad((string) (1300 + $index), 4, '0', STR_PAD_LEFT), 'created_at' => now()->subMinutes($index * 17)]);
        $reporter = new User(['name' => 'Member Demo '.$index, 'email' => 'member'.$index.'@example.test']);
        $season = new Season(['name' => 'PCPM 41']);
        $stage = new Stage(['name' => 'Tahap 1']);
        $exam = new ExamSet(['title' => 'Tryout Gratis Tahap 1']);
        $subtest = new ExamSubtest(['title' => 'Verbal']);
        $version = new QuestionVersion(['version_no' => 2, 'stem_html' => '<p>Soal preview</p>']);
        $version->forceFill(['public_id' => '01K3M9T7QK0000000000001401']);
        $report->setRelation('reporter', $reporter);
        $report->setRelation('season', $season);
        $report->setRelation('stage', $stage);
        $report->setRelation('examSet', $exam);
        $report->setRelation('examSubtest', $subtest);
        $report->setRelation('assignee', null);
        $report->setRelation('questionVersion', $version);

        return $report;
    }
}
