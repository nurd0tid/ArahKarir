<?php

namespace App\Http\Controllers\Api\V1\Exam;

use App\Actions\Exam\FinalizeExamAttempt;
use App\Actions\Exam\FinishExamSubtest;
use App\Actions\Exam\HeartbeatExamAttempt;
use App\Actions\Exam\NavigateExamAttempt;
use App\Actions\Exam\SaveExamAnswer;
use App\Actions\Exam\StartExamAttempt;
use App\Actions\Exam\StartNextExamSubtest;
use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptSubtestStatus;
use App\Enums\ExamFinalizationReason;
use App\Exceptions\ExamAttemptException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\NavigateExamAttemptRequest;
use App\Http\Requests\Exam\SaveExamAnswerRequest;
use App\Http\Requests\Exam\StartExamAttemptRequest;
use App\Http\Responses\ApiResponse;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptItem;
use App\Models\ExamAttemptSubtest;
use App\Models\ExamSet;
use App\Models\ExamSubtest;
use App\Models\User;
use App\Services\Exam\ActiveAttemptPayloadBuilder;
use App\Services\Exam\AttemptCompletionPayloadBuilder;
use App\Support\Http\RequestContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ExamAttemptController extends Controller
{
    public function start(StartExamAttemptRequest $request, ExamSet $exam, StartExamAttempt $start, ActiveAttemptPayloadBuilder $payloads, ApiResponse $api, RequestContext $context, FinalizeExamAttempt $finalize): JsonResponse
    {
        $user = $this->user($request);
        $subtest = ExamSubtest::query()->where('public_id', $request->validated('subtest_id'))->where('exam_set_id', $exam->getKey())->firstOrFail();

        try {
            $result = $start->execute($user, $exam, $subtest, $context->requestId($request));
        } catch (ExamAttemptException $exception) {
            $this->autoFinalizeExpired($user, $exception, $finalize, $context->requestId($request));

            throw $exception;
        }

        return $api->success(
            $request,
            $result->resumed ? 'EXAM_ATTEMPT_IN_PROGRESS' : 'EXAM_ATTEMPT_STARTED',
            $result->resumed ? 'Attempt aktif dilanjutkan.' : 'Attempt dimulai.',
            $payloads->build($result->attempt),
            $result->resumed ? 200 : 201,
        );
    }

    public function show(Request $request, ExamAttempt $attempt, ActiveAttemptPayloadBuilder $payloads, AttemptCompletionPayloadBuilder $completions, FinalizeExamAttempt $finalize, ApiResponse $api, RequestContext $context): JsonResponse
    {
        $user = $this->user($request);
        $this->owned($user, $attempt);

        if ($this->expired($attempt)) {
            $result = $finalize->execute($user, $attempt, ExamFinalizationReason::AutoSubmitted, $context->requestId($request));

            return $api->error($request, 'EXAM_ATTEMPT_EXPIRED', 'Waktu tryout telah berakhir.', 410, data: $result->safeSummary());
        }
        if ($attempt->status !== ExamAttemptStatus::Active || ! $attempt->subtests()->where('status', ExamAttemptSubtestStatus::Active)->exists()) {
            return $api->success($request, 'EXAM_SUBTEST_COMPLETED', 'Ringkasan progres attempt dimuat.', $completions->build($attempt));
        }

        return $api->success($request, 'EXAM_ATTEMPT_LOADED', 'Attempt aktif dimuat.', $payloads->build($attempt));
    }

    public function saveAnswer(SaveExamAnswerRequest $request, ExamAttempt $attempt, ExamAttemptItem $item, SaveExamAnswer $save, FinalizeExamAttempt $finalize, ApiResponse $api, RequestContext $context): JsonResponse
    {
        $user = $this->user($request);

        try {
            $result = $save->execute($user, $attempt, $item, $request->validated('answer'), (int) $request->validated('client_seq'), $context->requestId($request));
        } catch (ExamAttemptException $exception) {
            $this->autoFinalizeExpired($user, $exception, $finalize, $context->requestId($request));

            throw $exception;
        }

        return $api->success($request, 'EXAM_ANSWER_SAVED', 'Jawaban tersimpan.', [
            'attempt_id' => $attempt->public_id,
            'item_id' => $item->public_id,
            'answer' => $result->answer,
            'client_seq' => $result->clientSeq,
            'answered_count' => $result->answeredCount,
            'idempotent' => $result->idempotent,
        ]);
    }

    public function heartbeat(Request $request, ExamAttempt $attempt, HeartbeatExamAttempt $heartbeat, FinalizeExamAttempt $finalize, ApiResponse $api, RequestContext $context): JsonResponse
    {
        $user = $this->user($request);

        try {
            $data = $heartbeat->execute($user, $attempt);
        } catch (ExamAttemptException $exception) {
            $this->autoFinalizeExpired($user, $exception, $finalize, $context->requestId($request));

            throw $exception;
        }

        return $api->success($request, 'EXAM_HEARTBEAT_ACCEPTED', 'Sinkronisasi waktu berhasil.', $data);
    }

    public function navigate(NavigateExamAttemptRequest $request, ExamAttempt $attempt, NavigateExamAttempt $navigate, ActiveAttemptPayloadBuilder $payloads, FinalizeExamAttempt $finalize, ApiResponse $api, RequestContext $context): JsonResponse
    {
        $user = $this->user($request);
        $item = ExamAttemptItem::query()->where('public_id', $request->validated('target_item_id'))->firstOrFail();

        try {
            $moved = $navigate->execute($user, $attempt, $item, $context->requestId($request));
        } catch (ExamAttemptException $exception) {
            $this->autoFinalizeExpired($user, $exception, $finalize, $context->requestId($request));

            throw $exception;
        }

        return $api->success($request, 'EXAM_NAVIGATION_UPDATED', 'Navigasi soal diperbarui.', $payloads->build($moved));
    }

    public function submit(Request $request, ExamAttempt $attempt, FinalizeExamAttempt $finalize, ApiResponse $api, RequestContext $context): JsonResponse
    {
        $user = $this->user($request);
        $this->owned($user, $attempt);
        $reason = $this->expired($attempt) ? ExamFinalizationReason::AutoSubmitted : ExamFinalizationReason::Submitted;
        $result = $finalize->execute($user, $attempt, $reason, $context->requestId($request));

        return $api->success(
            $request,
            $reason === ExamFinalizationReason::AutoSubmitted ? 'EXAM_AUTO_SUBMITTED' : 'EXAM_SUBMITTED',
            $reason === ExamFinalizationReason::AutoSubmitted ? 'Waktu berakhir dan attempt dikirim otomatis.' : 'Attempt berhasil dikirim.',
            $result->safeSummary(),
        );
    }

    public function finishSubtest(Request $request, ExamAttempt $attempt, ExamAttemptSubtest $subtest, FinishExamSubtest $finish, AttemptCompletionPayloadBuilder $payloads, ApiResponse $api, RequestContext $context): JsonResponse
    {
        $result = $finish->execute($this->user($request), $attempt, $subtest, $context->requestId($request));
        $reason = $result->subtest->finalization_reason;
        $code = $result->attemptFinalized
            ? match ($result->attempt->status) {
                ExamAttemptStatus::AutoSubmitted => 'EXAM_AUTO_SUBMITTED',
                ExamAttemptStatus::FinishedEarly => 'EXAM_FINISHED_EARLY',
                default => 'EXAM_SUBMITTED',
            }
        : ($reason === ExamFinalizationReason::AutoSubmitted->value ? 'EXAM_SUBTEST_AUTO_SUBMITTED' : 'EXAM_SUBTEST_COMPLETED');

        return $api->success(
            $request,
            $code,
            $result->attemptFinalized ? 'Seluruh subtest telah diselesaikan.' : 'Subtest selesai. Lanjutkan saat kamu siap.',
            array_merge($payloads->build($result->attempt), ['idempotent' => $result->idempotent]),
        );
    }

    public function startSubtest(Request $request, ExamAttempt $attempt, ExamAttemptSubtest $subtest, StartNextExamSubtest $start, ActiveAttemptPayloadBuilder $payloads, ApiResponse $api, RequestContext $context): JsonResponse
    {
        $started = $start->execute($this->user($request), $attempt, $subtest, $context->requestId($request));

        return $api->success($request, 'EXAM_SUBTEST_STARTED', 'Subtest berikutnya dimulai.', $payloads->build($started));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function owned(User $user, ExamAttempt $attempt): void
    {
        if ($attempt->user_id !== $user->getKey()) {
            throw new ExamAttemptException('RESOURCE_NOT_FOUND', 'Attempt tidak ditemukan.', 404);
        }
    }

    private function expired(ExamAttempt $attempt): bool
    {
        if ($attempt->expires_at <= now()) {
            return true;
        }

        $subtest = $attempt->subtests()->where('status', ExamAttemptSubtestStatus::Active)->first();

        return $subtest !== null && $subtest->expires_at !== null && $subtest->expires_at <= now();
    }

    private function autoFinalizeExpired(User $user, ExamAttemptException $exception, FinalizeExamAttempt $finalize, string $requestId): void
    {
        if ($exception->errorCode !== 'EXAM_ATTEMPT_EXPIRED') {
            return;
        }
        $publicId = $exception->safeData['attempt_id'] ?? null;
        if (! is_string($publicId)) {
            return;
        }
        $attempt = ExamAttempt::query()->where('public_id', $publicId)->where('user_id', $user->getKey())->first();
        if ($attempt instanceof ExamAttempt && $attempt->status === ExamAttemptStatus::Active) {
            $finalize->execute($user, $attempt, ExamFinalizationReason::AutoSubmitted, $requestId);
        }
    }
}
