<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Member\ProfileCompletionResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class RequireCompleteProfile
{
    public function __construct(
        private ProfileCompletionResolver $profiles,
        private ApiResponse $api,
    ) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);
        $completion = $this->profiles->resolve($user);

        if ($completion->complete) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return $this->api->error(
                request: $request,
                code: 'PROFILE_INCOMPLETE',
                message: 'Lengkapi data diri terlebih dahulu.',
                status: 409,
                data: [
                    'action' => 'complete_profile',
                    'route' => route('member.profile.show', absolute: false),
                    'completion_percent' => $completion->percent,
                ],
            );
        }

        return to_route('member.dashboard')->with([
            'toast_type' => 'warning',
            'toast_message' => 'Lengkapi data diri terlebih dahulu.',
            'profile_gate_route' => route('member.profile.show'),
        ]);
    }
}
