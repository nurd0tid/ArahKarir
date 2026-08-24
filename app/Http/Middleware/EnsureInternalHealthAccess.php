<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureInternalHealthAccess
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $allowedIps = (array) config('operations.health.allowed_ips', []);
        if (in_array($request->ip(), $allowedIps, true)) {
            return $next($request);
        }

        $expected = config('operations.health.token');
        $provided = $request->bearerToken() ?? $request->header('X-Health-Token');
        if (is_string($expected) && $expected !== '' && is_string($provided) && hash_equals($expected, $provided)) {
            return $next($request);
        }

        abort(404);
    }
}
