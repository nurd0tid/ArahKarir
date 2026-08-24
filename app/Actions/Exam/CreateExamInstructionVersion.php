<?php

namespace App\Actions\Exam;

use App\Models\ExamAuditEvent;
use App\Models\ExamInstructionVersion;
use App\Models\ExamSet;
use App\Models\ExamSubtest;
use App\Models\User;
use App\Support\Content\HtmlContentSanitizer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class CreateExamInstructionVersion
{
    public function __construct(private HtmlContentSanitizer $sanitizer) {}

    public function execute(ExamSet $exam, ?ExamSubtest $subtest, string $contentHtml, User $actor, ?string $requestId = null): ExamInstructionVersion
    {
        if (! $actor->can('exams.update')) {
            throw new AuthorizationException('Tidak diizinkan mengubah instruksi exam.');
        }
        if ($subtest !== null && $subtest->exam_set_id !== $exam->getKey()) {
            throw new InvalidArgumentException('Subtest tidak berada pada exam set yang dipilih.');
        }
        $content = $this->sanitizer->sanitize($contentHtml);
        if (trim(strip_tags($content)) === '') {
            throw new InvalidArgumentException('Isi instruksi wajib diisi.');
        }

        return DB::transaction(function () use ($exam, $subtest, $content, $actor, $requestId): ExamInstructionVersion {
            ExamSet::query()->whereKey($exam->getKey())->lockForUpdate()->firstOrFail();
            $query = ExamInstructionVersion::query()->where('exam_set_id', $exam->getKey());
            $subtest === null ? $query->whereNull('subtest_id') : $query->where('subtest_id', $subtest->getKey());
            $versionNo = ((int) $query->max('version_no')) + 1;
            $version = ExamInstructionVersion::query()->create(['exam_set_id' => $exam->getKey(), 'subtest_id' => $subtest?->getKey(), 'context' => $subtest === null ? 'general' : 'subtest', 'version_no' => $versionNo, 'content_html' => $content, 'created_by' => $actor->getKey()]);
            ExamAuditEvent::query()->create(['exam_set_id' => $exam->getKey(), 'actor_user_id' => $actor->getKey(), 'action' => 'instruction.version_created', 'request_id' => $requestId, 'safe_metadata' => ['context' => $subtest === null ? 'general' : 'subtest', 'subtest_id' => $subtest?->getKey(), 'version_no' => $versionNo], 'created_at' => now()]);

            return $version;
        });
    }
}
