<?php

namespace App\Actions\Exam;

use App\Enums\QuestionReportIssueType;
use App\Enums\QuestionReportStatus;
use App\Models\QuestionReport;
use App\Models\QuestionReportEvent;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class TriageQuestionReport
{
    public function execute(User $actor, QuestionReport $report, QuestionReportIssueType $issue, QuestionReportStatus $status, ?User $assignee, ?string $notes = null, ?string $requestId = null): QuestionReport
    {
        if (! $actor->can('question_reports.review')) {
            throw new AuthorizationException;
        }
        if (! in_array($status, [QuestionReportStatus::UnderReview, QuestionReportStatus::NeedsContentFix, QuestionReportStatus::NoIssue, QuestionReportStatus::Closed], true)) {
            throw new \InvalidArgumentException('Status triage tidak valid.');
        }
        $notes = $notes === null ? null : Str::of(strip_tags($notes))->squish()->limit(2000, '')->toString();

        return DB::transaction(function () use ($actor, $report, $issue, $status, $assignee, $notes, $requestId): QuestionReport {
            $locked = QuestionReport::query()->whereKey($report->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;
            $locked->forceFill([
                'triage_issue_type' => $issue, 'status' => $status, 'assigned_to_user_id' => $assignee?->getKey(),
                'resolution_note' => $notes, 'closed_at' => $status === QuestionReportStatus::Closed ? now() : null,
            ])->save();
            QuestionReportEvent::query()->create(['question_report_id' => $locked->getKey(), 'actor_user_id' => $actor->getKey(), 'event_type' => 'report.triaged', 'from_status' => $from->value, 'to_status' => $status->value, 'notes' => $notes, 'request_id' => $requestId, 'created_at' => now()]);

            return $locked->fresh();
        });
    }
}
