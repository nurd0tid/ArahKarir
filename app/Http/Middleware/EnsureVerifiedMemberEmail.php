<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureVerifiedMemberEmail
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        if ($user->email_verified_at === null) {
            if ($request->expectsJson()) {
                abort(403, 'Verifikasi email diperlukan.');
            }

            return to_route('verification.otp.show');
        }

        return $next($request);
    }
}
