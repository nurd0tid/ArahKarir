<?php

namespace App\Http\Responses;

use App\Exceptions\CommerceOperationException;
use App\Exceptions\ExamAttemptException;
use App\Exceptions\MediaProviderException;
use App\Exceptions\QuestionReportException;
use App\Support\Http\RequestContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

final readonly class ApiExceptionRenderer
{
    public function __construct(
        private ApiResponse $responses,
        private RequestContext $context,
    ) {}

    public function render(Request $request, Throwable $throwable): JsonResponse
    {
        [$status, $code, $message, $errors] = $this->map($request, $throwable);

        $logContext = array_merge(
            $this->context->logFields($request, $status, $code),
            [
                'exception' => $throwable::class,
                'error_fingerprint' => $status >= 500 ? $this->fingerprint($throwable) : null,
            ],
        );

        Log::log($status >= 500 ? 'error' : 'warning', 'api.request.failed', $logContext);

        $response = $this->responses->error(
            request: $request,
            code: $code,
            message: $message,
            status: $status,
            errors: $errors,
            data: $throwable instanceof ExamAttemptException ? $throwable->safeData : null,
        );

        if ($throwable instanceof HttpExceptionInterface) {
            $response->headers->add($throwable->getHeaders());
        }

        return $response;
    }

    /**
     * @return array{int, string, string, array<string, array<int, string>>|null}
     */
    private function map(Request $request, Throwable $throwable): array
    {
        if ($throwable instanceof CommerceOperationException) {
            return [$throwable->httpStatus, $throwable->apiCode, $throwable->getMessage(), null];
        }

        if ($throwable instanceof ExamAttemptException) {
            return [$throwable->httpStatus, $throwable->errorCode, $throwable->getMessage(), null];
        }

        if ($throwable instanceof QuestionReportException) {
            return [$throwable->httpStatus, $throwable->errorCode, $throwable->getMessage(), null];
        }

        if ($throwable instanceof MediaProviderException) {
            return [$throwable->httpStatus, $throwable->errorCode, $throwable->getMessage(), null];
        }

        if ($throwable instanceof ValidationException) {
            if ($request->routeIs('api.v1.exam-attempts.question-reports.store')) {
                return [422, 'QUESTION_REPORT_VALIDATION_FAILED', 'Alasan laporan belum valid.', $throwable->errors()];
            }
            if ($request->routeIs('api.v1.exam-attempts.answers.update')) {
                return [422, 'EXAM_ANSWER_INVALID', 'Jawaban tidak valid.', $throwable->errors()];
            }
            if ($request->routeIs('login.store')) {
                return [422, 'AUTH_INVALID_CREDENTIALS', 'Email atau password tidak sesuai, atau akun belum dapat digunakan.', null];
            }

            return [422, 'VALIDATION_FAILED', 'Beberapa data belum valid.', $throwable->errors()];
        }

        if ($throwable instanceof AuthenticationException) {
            return [401, 'UNAUTHENTICATED', 'Autentikasi diperlukan.', null];
        }

        if ($throwable instanceof AuthorizationException) {
            return [403, 'FORBIDDEN', 'Anda tidak memiliki akses untuk tindakan ini.', null];
        }

        if ($throwable instanceof ModelNotFoundException || $throwable instanceof NotFoundHttpException) {
            return [404, 'RESOURCE_NOT_FOUND', 'Resource tidak ditemukan.', null];
        }

        if ($throwable instanceof HttpExceptionInterface) {
            if ($request->routeIs('api.v1.exam-attempts.answers.update') && $throwable->getStatusCode() === 429) {
                return [429, 'EXAM_ANSWER_RATE_LIMITED', 'Penyimpanan jawaban terlalu sering. Coba kembali sesaat lagi.', null];
            }
            if ($request->routeIs('login.store') && $throwable->getStatusCode() === 429) {
                return [429, 'AUTH_RATE_LIMITED', 'Terlalu banyak percobaan login. Silakan coba kembali nanti.', null];
            }

            return $this->mapHttpStatus($throwable->getStatusCode());
        }

        return [500, 'INTERNAL_ERROR', 'Terjadi kendala pada server. Silakan coba kembali.', null];
    }

    /**
     * @return array{int, string, string, null}
     */
    private function mapHttpStatus(int $status): array
    {
        return match ($status) {
            401 => [401, 'UNAUTHENTICATED', 'Autentikasi diperlukan.', null],
            403 => [403, 'FORBIDDEN', 'Anda tidak memiliki akses untuk tindakan ini.', null],
            404 => [404, 'RESOURCE_NOT_FOUND', 'Resource tidak ditemukan.', null],
            409 => [409, 'CONFLICT', 'Permintaan bertentangan dengan kondisi resource saat ini.', null],
            419 => [419, 'SESSION_EXPIRED', 'Sesi telah berakhir. Silakan masuk kembali.', null],
            422 => [422, 'VALIDATION_FAILED', 'Beberapa data belum valid.', null],
            429 => [429, 'RATE_LIMITED', 'Terlalu banyak permintaan. Silakan coba kembali.', null],
            503 => [503, 'SERVICE_UNAVAILABLE', 'Layanan sedang tidak tersedia. Silakan coba kembali.', null],
            default => [500, 'INTERNAL_ERROR', 'Terjadi kendala pada server. Silakan coba kembali.', null],
        };
    }

    private function fingerprint(Throwable $throwable): string
    {
        return substr(hash('sha256', implode('|', [
            $throwable::class,
            $throwable->getFile(),
            (string) $throwable->getLine(),
        ])), 0, 24);
    }
}
