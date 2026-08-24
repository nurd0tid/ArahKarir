<?php

namespace App\Http\Middleware;

use App\Enums\RoleName;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Symfony\Component\HttpFoundation\Response;

final class RestrictPublicPasswordResetToNonPrivileged
{
    public function __construct(private readonly ThrottleRequests $throttle) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('password.email')) {
            return $next($request);
        }

        return $this->throttle->handle($request, function (Request $request) use ($next): Response {
            return $this->handlePasswordResetRequest($request, $next);
        }, 'password-reset-link');
    }

    private function handlePasswordResetRequest(Request $request, Closure $next): Response
    {
        $email = mb_strtolower(trim($request->string('email')->toString()));
        $user = User::query()->where('email', $email)->first();

        if ($user?->hasAnyRole([
            RoleName::Superadmin->value,
            RoleName::Admin->value,
            RoleName::Staff->value,
            RoleName::CustomerService->value,
        ])) {
            return app(SuccessfulPasswordResetLinkRequestResponse::class, ['status' => Password::RESET_LINK_SENT])->toResponse($request);
        }

        return $next($request);
    }
}
