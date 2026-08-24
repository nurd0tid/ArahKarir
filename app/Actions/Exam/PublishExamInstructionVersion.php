<?php

namespace App\Actions\Exam;

use App\Models\ExamAuditEvent;
use App\Models\ExamInstructionVersion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class PublishExamInstructionVersion
{
    public function execute(ExamInstructionVersion $instruction, User $actor, ?string $requestId = null): ExamInstructionVersion
    {
        if (! $actor->can('exams.publish')) {
            throw new AuthorizationException('Tidak diizinkan memublikasikan instruksi exam.');
        }

        return DB::transaction(function () use ($instruction, $actor, $requestId): ExamInstructionVersion {
            $locked = ExamInstructionVersion::query()->whereKey($instruction->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->published_at === null) {
                $locked->forceFill(['published_at' => now(), 'locked_at' => now()])->save();
                ExamAuditEvent::query()->create(['exam_set_id' => $locked->exam_set_id, 'actor_user_id' => $actor->getKey(), 'action' => 'instruction.published', 'request_id' => $requestId, 'safe_metadata' => ['instruction_version_id' => $locked->getKey(), 'version_no' => $locked->version_no], 'created_at' => now()]);
            }

            return $locked;
        });
    }
}
