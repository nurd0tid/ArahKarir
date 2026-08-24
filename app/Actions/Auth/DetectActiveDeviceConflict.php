<?php

namespace App\Actions\Auth;

use App\Enums\SecurityEventType;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Auth\LoginChallengeService;
use App\Services\Auth\SecurityEventRecorder;
use App\Services\Auth\UserSessionManager;
use Closure;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;

final readonly class DetectActiveDeviceConflict
{
    public function __construct(
        private StatefulGuard $guard,
        private UserSessionManager $sessions,
        private LoginChallengeService $challenges,
        private SecurityEventRecorder $events,
        private ApiResponse $api,
    ) {}

    /** @param Closure(Request): mixed $next */
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $this->guard->user();

        if (! $user instanceof User || ! $this->sessions->hasConflict($user)) {
            return $next($request);
        }

        $summary = $this->sessions->latestActiveSummary($user);
        $token = $this->challenges->issue($user, $request, $request->boolean('remember'));
        $this->events->record(SecurityEventType::DeviceConflict, $request, $user);

        $request->attributes->set('suppress_security_logout_event', true);
        $this->guard->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put([
            'device_login_challenge' => $token,
            'device_login_summary' => $summary,
        ]);

        if ($request->wantsJson()) {
            return $this->api->error(
                request: $request,
                code: 'ACTIVE_DEVICE_CONFLICT',
                message: 'Akun sedang aktif di perangkat lain.',
                status: 409,
                meta: ['redirect_url' => route('login.device.show')],
            );
        }

        return redirect()->route('login.device.show');
    }
}
