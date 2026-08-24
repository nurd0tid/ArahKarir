<?php

namespace App\Http\Controllers\Member;

use App\Actions\Exam\FinalizeExamAttempt;
use App\Actions\Exam\StartExamAttempt;
use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptSubtestStatus;
use App\Enums\ExamFinalizationReason;
use App\Exceptions\ExamAttemptException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\StartExamAttemptRequest;
use App\Models\ExamAttempt;
use App\Models\ExamSet;
use App\Models\ExamSubtest;
use App\Models\User;
use App\Services\Exam\ActiveAttemptPayloadBuilder;
use App\Services\Exam\AttemptCompletionPayloadBuilder;
use App\Support\Http\RequestContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MemberExamAttemptController extends Controller
{
    public function start(StartExamAttemptRequest $request, ExamSet $exam, StartExamAttempt $start, RequestContext $context): RedirectResponse
    {
        $user = $this->user($request);
        $subtest = ExamSubtest::query()->where('public_id', $request->validated('subtest_id'))->where('exam_set_id', $exam->getKey())->firstOrFail();

        try {
            $result = $start->execute($user, $exam, $subtest, $context->requestId($request));
        } catch (ExamAttemptException $exception) {
            return back()->with('toast_type', 'warning')->with('toast_message', $exception->getMessage());
        }

        return to_route('member.exam-attempts.show', $result->attempt)
            ->with('toast_message', $result->resumed ? 'Attempt aktif dilanjutkan.' : 'Attempt dimulai.');
    }

    public function show(Request $request, ExamAttempt $attempt, ActiveAttemptPayloadBuilder $payloads, AttemptCompletionPayloadBuilder $completions, FinalizeExamAttempt $finalize, RequestContext $context): View
    {
        $user = $this->user($request);
        abort_unless($attempt->user_id === $user->getKey(), 404);

        $activeSubtest = $attempt->subtests()->where('status', ExamAttemptSubtestStatus::Active)->first();
        $expired = $attempt->expires_at <= now() || ($activeSubtest !== null && $activeSubtest->expires_at !== null && $activeSubtest->expires_at <= now());
        if ($attempt->status === ExamAttemptStatus::Active && $expired) {
            $finalize->execute($user, $attempt, ExamFinalizationReason::AutoSubmitted, $context->requestId($request));
            $attempt->refresh();
        }

        return view('member.exams.attempt', [
            'title' => 'Mengerjakan Tryout',
            'attempt' => $attempt,
            'attemptData' => $attempt->status === ExamAttemptStatus::Active && $attempt->subtests()->where('status', ExamAttemptSubtestStatus::Active)->exists() ? $payloads->build($attempt) : $completions->build($attempt),
            'endpoints' => [
                'bootstrap' => route('api.v1.exam-attempts.show', $attempt),
                'answer' => route('api.v1.exam-attempts.answers.update', [$attempt, '__ITEM__']),
                'navigation' => route('api.v1.exam-attempts.navigation', $attempt),
                'heartbeat' => route('api.v1.exam-attempts.heartbeat', $attempt),
                'submit' => route('api.v1.exam-attempts.submit', $attempt),
                'finishSubtest' => route('api.v1.exam-attempts.subtests.finish', [$attempt, '__SUBTEST__']),
                'startSubtest' => route('api.v1.exam-attempts.subtests.start', [$attempt, '__SUBTEST__']),
                'report' => route('api.v1.exam-attempts.question-reports.store', $attempt),
            ],
        ]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
