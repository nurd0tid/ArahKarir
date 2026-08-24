<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Auth\UserSessionManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnforceTrackedSession
{
    public function __construct(
        private UserSessionManager $sessions,
        private ApiResponse $api,
    ) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $this->sessions->currentIsRevoked($request, $user)) {
            $request->attributes->set('suppress_security_logout_event', true);
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return $this->api->error($request, 'SESSION_EXPIRED', 'Sesi telah berakhir. Silakan masuk kembali.', 401);
            }

            return redirect()->route('login')->withErrors(['email' => 'Sesi telah berakhir. Silakan masuk kembali.']);
        }

        if ($user instanceof User) {
            $this->sessions->touchIfDue($request, $user);
        }

        $response = $next($request);
        $user = $request->user();

        if ($user instanceof User && ! $request->session()->has('auth_session_public_id')) {
            $this->sessions->recordCurrent($request, $user);
        }

        return $response;
    }
}
