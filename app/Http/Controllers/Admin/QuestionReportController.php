<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Exam\RegradeExamAttempt;
use App\Actions\Exam\ResolveQuestionReportWithVersion;
use App\Actions\Exam\TriageQuestionReport;
use App\Enums\QuestionReportIssueType;
use App\Enums\QuestionReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RegradeExamAttemptRequest;
use App\Http\Requests\Admin\ResolveQuestionReportRequest;
use App\Http\Requests\Admin\TriageQuestionReportRequest;
use App\Models\QuestionReport;
use App\Models\User;
use App\Services\Exam\ActiveQuestionPayloadBuilder;
use App\Services\Exam\QuestionAnswerKeyService;
use App\Support\Http\RequestContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use JsonException;

final class QuestionReportController extends Controller
{
    public function index(Request $request): View
    {
        $query = QuestionReport::query()->with(['reporter', 'season', 'stage', 'examSet', 'examSubtest', 'assignee', 'questionVersion'])->latest();
        foreach (['status', 'triage_issue_type', 'season_id', 'stage_id', 'exam_set_id', 'assigned_to_user_id'] as $filter) {
            $value = $request->input($filter);
            if (is_string($value) && $value !== '') {
                $query->where($filter, $value);
            }
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date('date_to'));
        }

        return view('admin.question-reports.index', ['title' => 'Question Reports', 'reports' => $query->paginate(20)->withQueryString(), 'statuses' => QuestionReportStatus::cases(), 'issueTypes' => QuestionReportIssueType::cases()]);
    }

    public function show(Request $request, QuestionReport $report, ActiveQuestionPayloadBuilder $questions, QuestionAnswerKeyService $keys): View
    {
        $report->load(['reporter', 'season', 'stage', 'examSet', 'examSubtest', 'assignee', 'questionVersion.question', 'questionVersion.options', 'replacementVersion', 'events.actor', 'attempt']);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return view('admin.question-reports.show', ['title' => 'Detail Question Report', 'report' => $report, 'questionPayload' => $questions->build($report->questionVersion), 'answerKey' => $user->can('questions.answer_key.read') ? $keys->forScoring($report->questionVersion) : null, 'issueTypes' => QuestionReportIssueType::cases(), 'statuses' => [QuestionReportStatus::UnderReview, QuestionReportStatus::NeedsContentFix, QuestionReportStatus::NoIssue, QuestionReportStatus::Closed]]);
    }

    public function triage(TriageQuestionReportRequest $request, QuestionReport $report, TriageQuestionReport $triage, RequestContext $context): RedirectResponse
    {
        $actor = $this->actor($request);
        $assigneeId = $request->validated('assignee_id');
        $assignee = is_string($assigneeId) ? User::query()->where('public_id', $assigneeId)->firstOrFail() : null;
        $triage->execute($actor, $report, QuestionReportIssueType::from((string) $request->validated('issue_type')), QuestionReportStatus::from((string) $request->validated('status')), $assignee, $request->validated('notes'), $context->requestId($request));

        return back()->with('toast_message', 'Triage laporan diperbarui.');
    }

    /** @throws JsonException */
    public function resolve(ResolveQuestionReportRequest $request, QuestionReport $report, ResolveQuestionReportWithVersion $resolve, RequestContext $context): RedirectResponse
    {
        $definition = json_decode((string) $request->validated('definition_json'), true, 512, JSON_THROW_ON_ERROR);
        abort_unless(is_array($definition), 422);
        $resolve->execute($this->actor($request), $report, $definition, (string) $request->validated('resolution_note'), $context->requestId($request));

        return back()->with('toast_message', 'Replacement question version dibuat dan laporan ditautkan.');
    }

    public function regrade(RegradeExamAttemptRequest $request, QuestionReport $report, RegradeExamAttempt $regrade, RequestContext $context): RedirectResponse
    {
        $run = $regrade->execute($this->actor($request), $report, (string) $request->validated('reason'), $context->requestId($request));

        return back()->with('toast_message', 'Regrade tercatat: '.number_format((float) $run->old_score, 3).' → '.number_format((float) $run->new_score, 3).'.');
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
