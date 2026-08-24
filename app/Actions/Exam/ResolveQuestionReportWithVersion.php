<?php

namespace App\Actions\Exam;

use App\Enums\QuestionReportStatus;
use App\Models\QuestionReport;
use App\Models\QuestionReportEvent;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class ResolveQuestionReportWithVersion
{
    public function __construct(private CreateQuestionVersion $versions) {}

    /** @param array<string, mixed> $definition */
    public function execute(User $actor, QuestionReport $report, array $definition, string $note, ?string $requestId = null): QuestionReport
    {
        if (! $actor->can('question_reports.resolve') || ! $actor->can('questions.version.create')) {
            throw new AuthorizationException;
        }
        $note = Str::of(strip_tags($note))->squish()->limit(2000, '')->toString();
        if (mb_strlen($note) < 10) {
            throw new \InvalidArgumentException('Catatan resolusi minimal 10 karakter.');
        }

        return DB::transaction(function () use ($actor, $report, $definition, $note, $requestId): QuestionReport {
            $locked = QuestionReport::query()->whereKey($report->getKey())->lockForUpdate()->firstOrFail();
            $locked->loadMissing('questionVersion.question');
            $replacement = $this->versions->execute($locked->questionVersion->question, $definition, (int) $actor->getKey(), $requestId);
            $from = $locked->status;
            $locked->forceFill(['status' => QuestionReportStatus::Resolved, 'resolution_code' => 'replacement_version_created', 'resolution_note' => $note, 'replacement_question_version_id' => $replacement->getKey(), 'resolved_at' => now()])->save();
            QuestionReportEvent::query()->create(['question_report_id' => $locked->getKey(), 'actor_user_id' => $actor->getKey(), 'event_type' => 'report.resolved_with_version', 'from_status' => $from->value, 'to_status' => QuestionReportStatus::Resolved->value, 'notes' => $note, 'request_id' => $requestId, 'created_at' => now()]);

            return $locked->fresh('replacementVersion');
        });
    }
}
