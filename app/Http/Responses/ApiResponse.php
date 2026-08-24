<?php

namespace App\Http\Responses;

use App\Support\Http\RequestContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class ApiResponse
{
    public function __construct(private RequestContext $context) {}

    /**
     * @param  array<string, mixed>  $meta
     */
    public function success(
        Request $request,
        string $code,
        string $message,
        mixed $data = null,
        int $status = 200,
        array $meta = [],
    ): JsonResponse {
        return $this->respond(
            request: $request,
            payload: [
                'success' => true,
                'code' => $code,
                'message' => $message,
                'data' => $data,
                'errors' => null,
                'meta' => $this->meta($request, $meta),
            ],
            status: $status,
        );
    }

    /**
     * @param  array<string, array<int, string>>|null  $errors
     * @param  array<string, mixed>  $meta
     */
    public function error(
        Request $request,
        string $code,
        string $message,
        int $status,
        ?array $errors = null,
        array $meta = [],
        mixed $data = null,
    ): JsonResponse {
        return $this->respond(
            request: $request,
            payload: [
                'success' => false,
                'code' => $code,
                'message' => $message,
                'data' => $data,
                'errors' => $errors,
                'meta' => $this->meta($request, $meta),
            ],
            status: $status,
        );
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function meta(Request $request, array $meta): array
    {
        return array_merge($meta, [
            'request_id' => $this->context->requestId($request),
            'timestamp' => now()->utc()->toIso8601String(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function respond(Request $request, array $payload, int $status): JsonResponse
    {
        return response()
            ->json($payload, $status, [], JSON_UNESCAPED_UNICODE)
            ->header('X-Request-ID', $this->context->requestId($request));
    }
}
