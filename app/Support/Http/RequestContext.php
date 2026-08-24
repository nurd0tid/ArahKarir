<?php

namespace App\Support\Http;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class RequestContext
{
    private const REQUEST_ID_ATTRIBUTE = 'request_id';

    private const STARTED_AT_ATTRIBUTE = 'request_started_at_ns';

    public function begin(Request $request): string
    {
        $requestId = $this->resolveIncomingId($request->headers->get('X-Request-ID'));

        $request->attributes->set(self::REQUEST_ID_ATTRIBUTE, $requestId);
        $request->attributes->set(self::STARTED_AT_ATTRIBUTE, hrtime(true));
        Log::withContext(['request_id' => $requestId]);

        return $requestId;
    }

    public function requestId(Request $request): string
    {
        $requestId = $request->attributes->get(self::REQUEST_ID_ATTRIBUTE);

        if (is_string($requestId) && $requestId !== '') {
            return $requestId;
        }

        return $this->begin($request);
    }

    /**
     * @return array<string, bool|float|int|string|null>
     */
    public function logFields(Request $request, int $status, ?string $code = null): array
    {
        $route = $request->route();
        $user = $request->user();
        $publicId = null;

        if ($user !== null) {
            $candidate = $user->getAttribute('public_id');
            $publicId = is_scalar($candidate) ? (string) $candidate : null;
        }

        return [
            'request_id' => $this->requestId($request),
            'code' => $code,
            'http_status' => $status,
            'route_name' => $route instanceof Route ? $route->getName() : null,
            'method' => $request->method(),
            'user_public_id' => $publicId,
            'duration_ms' => $this->durationMs($request),
            'release' => (string) config('app.release', 'local'),
        ];
    }

    private function resolveIncomingId(?string $candidate): string
    {
        if (is_string($candidate)) {
            $candidate = trim($candidate);

            if ($this->isApprovedFormat($candidate)) {
                return $candidate;
            }
        }

        return (string) Str::ulid();
    }

    private function isApprovedFormat(string $candidate): bool
    {
        return preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $candidate) === 1
            || preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $candidate) === 1;
    }

    private function durationMs(Request $request): float
    {
        $startedAt = $request->attributes->get(self::STARTED_AT_ATTRIBUTE);

        if (! is_int($startedAt)) {
            return 0.0;
        }

        return round(max(0, hrtime(true) - $startedAt) / 1_000_000, 2);
    }
}
