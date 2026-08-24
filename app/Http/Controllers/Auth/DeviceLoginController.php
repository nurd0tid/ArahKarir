<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SecurityEventType;
use App\Exceptions\DeviceChallengeException;
use App\Http\Controllers\Controller;
use App\Services\Auth\LoginChallengeService;
use App\Services\Auth\LoginDestinationResolver;
use App\Services\Auth\SecurityEventRecorder;
use App\Services\Auth\UserSessionManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class DeviceLoginController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if (! is_string($request->session()->get('device_login_challenge'))) {
            return to_route('login')->withErrors(['email' => 'Permintaan login sudah berakhir. Silakan masuk kembali.']);
        }

        $summary = $request->session()->get('device_login_summary');

        return view('auth.device-conflict', [
            'activeDevice' => is_array($summary) ? $summary : null,
        ]);
    }

    public function takeover(
        Request $request,
        LoginChallengeService $challenges,
        UserSessionManager $sessions,
        SecurityEventRecorder $events,
        LoginDestinationResolver $destinations,
    ): RedirectResponse {
        $token = $request->session()->pull('device_login_challenge');
        $request->session()->forget('device_login_summary');

        if (! is_string($token)) {
            return $this->expired();
        }

        try {
            $resolution = $challenges->consume($token);
        } catch (DeviceChallengeException) {
            return $this->expired();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Auth::guard('web')->login($resolution->user, $resolution->remember);
        $request->session()->regenerate();
        $sessions->recordCurrent($request, $resolution->user);
        $events->record(SecurityEventType::SessionTakeover, $request, $resolution->user, context: [
            'revoked_count' => $resolution->revokedCount,
            'previous_device_label' => $resolution->previousDeviceLabel,
        ]);

        if ($resolution->user->email_verified_at === null) {
            return to_route('verification.otp.show');
        }

        return redirect()->intended($destinations->for($resolution->user));
    }

    public function cancel(Request $request, LoginChallengeService $challenges): RedirectResponse
    {
        $token = $request->session()->pull('device_login_challenge');
        $request->session()->forget('device_login_summary');

        if (is_string($token)) {
            $challenges->cancel($token);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('status', 'Login dibatalkan. Perangkat lama tetap aktif.');
    }

    private function expired(): RedirectResponse
    {
        return to_route('login')->withErrors(['email' => 'Permintaan login sudah kedaluwarsa atau telah digunakan.']);
    }
}
