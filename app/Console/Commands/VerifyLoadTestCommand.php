<?php

namespace App\Console\Commands;

use App\Enums\ExamAttemptStatus;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptEvent;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

final class VerifyLoadTestCommand extends Command
{
    protected $signature = 'load-test:verify';

    protected $description = 'Verify durable invariants after the canonical k6 acceptance run';

    public function handle(): int
    {
        $path = storage_path('app/private/load-testing/context.json');
        if (! File::exists($path)) {
            $this->components->error('Run load-test:prepare first.');

            return self::FAILURE;
        }

        /** @var array<string, mixed> $context */
        $context = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
        /** @var array{start:int, count:int} $cohort */
        $cohort = $context['cohorts']['exam'];
        $emails = $this->emails($context, $cohort);
        $users = User::query()->whereIn('email', $emails)->get(['id']);
        $userIds = $users->pluck('id');
        $attempts = ExamAttempt::query()->whereIn('user_id', $userIds)->get(['id', 'user_id', 'exam_publication_id', 'status']);
        $attemptIds = $attempts->pluck('id');

        $checks = [
            'Exam cohort exists' => $users->count() === $cohort['count'],
            'One attempt per exam member' => $attempts->count() === $cohort['count']
                && $attempts->groupBy('user_id')->every(static fn (Collection $group): bool => $group->count() === 1),
            'Every attempt finalized' => $attempts->every(static fn (ExamAttempt $attempt): bool => $attempt->status === ExamAttemptStatus::Submitted),
            'One durable answer per attempt' => ExamAnswer::query()->whereIn('exam_attempt_id', $attemptIds)->count() === $cohort['count'],
            'Latest client sequence committed' => ExamAnswer::query()->whereIn('exam_attempt_id', $attemptIds)->where('client_seq', 2)->count() === $cohort['count'],
            'Start events persisted once' => ExamAttemptEvent::query()->whereIn('exam_attempt_id', $attemptIds)->where('event_type', 'attempt.started')->count() === $cohort['count'],
            'Finalize events persisted once' => ExamAttemptEvent::query()->whereIn('exam_attempt_id', $attemptIds)->where('event_type', 'attempt.submitted')->count() === $cohort['count'],
            'Successful logins audited' => SecurityEvent::query()->whereIn('user_id', $userIds)->where('event', 'login_succeeded')->count() >= $cohort['count'],
        ];

        $this->table(['Invariant', 'Result'], collect($checks)->map(
            static fn (bool $passed, string $name): array => [$name, $passed ? 'PASS' : 'FAIL'],
        )->values()->all());

        if (in_array(false, $checks, true)) {
            $this->components->error('One or more durable load-test invariants failed.');

            return self::FAILURE;
        }

        $this->components->info('All durable load-test invariants passed.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array{start:int, count:int}  $cohort
     * @return list<string>
     */
    private function emails(array $context, array $cohort): array
    {
        $emails = [];
        foreach (range($cohort['start'], $cohort['start'] + $cohort['count'] - 1) as $number) {
            $emails[] = $context['email_prefix'].str_pad((string) $number, 3, '0', STR_PAD_LEFT).$context['email_domain'];
        }

        return $emails;
    }
}
