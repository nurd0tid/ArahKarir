<?php

namespace App\Actions\Auth;

use App\Enums\SecurityEventType;
use App\Models\User;
use App\Services\Auth\SecurityEventRecorder;
use App\Services\Auth\UserSessionManager;
use Closure;
use Illuminate\Http\Request;

final readonly class RecordAuthenticatedSession
{
    public function __construct(
        private UserSessionManager $sessions,
        private SecurityEventRecorder $events,
    ) {}

    /** @param Closure(Request): mixed $next */
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();

        if ($user instanceof User) {
            $this->sessions->recordCurrent($request, $user);
            $this->events->record(SecurityEventType::LoginSucceeded, $request, $user);
        }

        return $next($request);
    }
}
