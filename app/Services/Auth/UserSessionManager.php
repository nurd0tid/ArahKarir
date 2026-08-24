<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Models\UserSession;
use App\Support\Security\DeviceLabelResolver;
use App\Support\Security\SecurityMetadata;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class UserSessionManager
{
    public function __construct(
        private SecurityMetadata $metadata,
        private DeviceLabelResolver $devices,
    ) {}

    public function hasConflict(User $user): bool
    {
        $this->expireStale($user);
        $limit = (int) config('auth_sessions.max_active_devices');

        return $limit > 0 && $user->userSessions()->active()->count() >= $limit;
    }

    /** @return array{device_label: string, last_seen_at: string}|null */
    public function latestActiveSummary(User $user): ?array
    {
        $session = $user->userSessions()->active()->latest('last_seen_at')->first();

        if ($session === null) {
            return null;
        }

        return [
            'device_label' => $session->device_label,
            'last_seen_at' => $session->lastSeenAt()->toIso8601String(),
        ];
    }

    public function recordCurrent(Request $request, User $user): UserSession
    {
        $publicId = $request->session()->get('auth_session_public_id');

        if (! is_string($publicId) || ! Str::isUlid($publicId)) {
            $publicId = (string) Str::ulid();
            $request->session()->put('auth_session_public_id', $publicId);
        }

        $session = $user->userSessions()->where('public_id', $publicId)->first();

        if ($session === null) {
            $session = new UserSession;
            $session->public_id = $publicId;
            $session->user()->associate($user);
            $session->first_seen_at = now();
        }

        $session->forceFill([
            'session_fingerprint_hash' => $this->metadata->hashRequired($publicId),
            'device_label' => $this->devices->resolve($request->userAgent()),
            'user_agent_hash' => $this->metadata->hash($request->userAgent()),
            'last_ip_hash' => $this->metadata->hash($request->ip()),
            'last_seen_at' => now(),
            'revoked_at' => null,
            'revoked_reason' => null,
        ])->save();
        $request->session()->put('auth_session_last_touched_at', now()->getTimestamp());

        return $session;
    }

    public function currentIsRevoked(Request $request, User $user): bool
    {
        $publicId = $request->session()->get('auth_session_public_id');

        if (! is_string($publicId)) {
            return false;
        }

        return $user->userSessions()->where('public_id', $publicId)->whereNotNull('revoked_at')->exists();
    }

    public function touchIfDue(Request $request, User $user): void
    {
        $lastTouched = (int) $request->session()->get('auth_session_last_touched_at', 0);

        if ($lastTouched + (int) config('auth_sessions.touch_interval_seconds') > now()->getTimestamp()) {
            return;
        }

        $publicId = $request->session()->get('auth_session_public_id');

        if (! is_string($publicId)) {
            $this->recordCurrent($request, $user);

            return;
        }

        $user->userSessions()->where('public_id', $publicId)->whereNull('revoked_at')->update([
            'last_seen_at' => now(),
            'last_ip_hash' => $this->metadata->hash($request->ip()),
            'updated_at' => now(),
        ]);
        $request->session()->put('auth_session_last_touched_at', now()->getTimestamp());
    }

    public function revokeCurrent(Request $request, User $user, string $reason): bool
    {
        $publicId = $request->session()->get('auth_session_public_id');

        if (! is_string($publicId)) {
            return false;
        }

        return $user->userSessions()->where('public_id', $publicId)->whereNull('revoked_at')->update([
            'revoked_at' => now(),
            'revoked_reason' => $reason,
            'updated_at' => now(),
        ]) === 1;
    }

    public function revokeAll(User $user, string $reason): int
    {
        return $user->userSessions()->whereNull('revoked_at')->update([
            'revoked_at' => now(),
            'revoked_reason' => $reason,
            'updated_at' => now(),
        ]);
    }

    /** @return Collection<int, UserSession> */
    public function activeSessions(User $user): Collection
    {
        $this->expireStale($user);

        return $user->userSessions()->active()->latest('last_seen_at')->get();
    }

    private function expireStale(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->userSessions()
                ->whereNull('revoked_at')
                ->where('last_seen_at', '<', now()->subMinutes((int) config('session.lifetime')))
                ->update([
                    'revoked_at' => now(),
                    'revoked_reason' => 'expired',
                    'updated_at' => now(),
                ]);
        });
    }
}
