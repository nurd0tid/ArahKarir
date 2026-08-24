<?php

namespace App\Http\Middleware;

use App\Support\Http\RequestContext;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final readonly class AssignRequestId
{
    public function __construct(private RequestContext $context) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->context->begin($request);
        $response = $next($request);
        $response->headers->set('X-Request-ID', $requestId);

        $code = null;

        if ($response instanceof JsonResponse) {
            $payload = $response->getData(true);
            $code = is_array($payload) && is_string($payload['code'] ?? null)
                ? $payload['code']
                : null;
        }

        Log::info('http.request.completed', $this->context->logFields(
            request: $request,
            status: $response->getStatusCode(),
            code: $code,
        ));

        return $response;
    }
}
