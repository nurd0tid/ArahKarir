<?php

namespace App\Services\Auth;

use App\Data\Auth\LoginChallengeResolution;
use App\Enums\DeviceChallengeFailure;
use App\Exceptions\DeviceChallengeException;
use App\Models\LoginChallenge;
use App\Models\User;
use App\Support\Security\DeviceLabelResolver;
use App\Support\Security\SecurityMetadata;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class LoginChallengeService
{
    public function __construct(
        private SecurityMetadata $metadata,
        private DeviceLabelResolver $devices,
        private UserSessionManager $sessions,
    ) {}

    public function issue(User $user, Request $request, bool $remember): string
    {
        $publicId = (string) Str::ulid();
        $secret = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $user->loginChallenges()->whereNull('consumed_at')->whereNull('cancelled_at')->update([
            'cancelled_at' => now(),
            'updated_at' => now(),
        ]);

        $challenge = new LoginChallenge([
            'public_id' => $publicId,
            'secret_digest' => $this->metadata->hashRequired($secret),
            'remember' => $remember,
            'device_label' => $this->devices->resolve($request->userAgent()),
            'user_agent_hash' => $this->metadata->hash($request->userAgent()),
            'ip_hash' => $this->metadata->hash($request->ip()),
            'expires_at' => now()->addSeconds((int) config('auth_sessions.challenge_ttl_seconds')),
        ]);
        $challenge->user()->associate($user);
        $challenge->save();

        return $publicId.'.'.$secret;
    }

    public function consume(string $token): LoginChallengeResolution
    {
        [$publicId, $secret] = $this->parts($token);

        $result = DB::transaction(function () use ($publicId, $secret): LoginChallengeResolution|DeviceChallengeFailure {
            $challenge = LoginChallenge::query()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            if ($challenge === null || ! hash_equals($challenge->secret_digest, $this->metadata->hashRequired($secret))) {
                throw new DeviceChallengeException(DeviceChallengeFailure::Invalid);
            }

            if ($challenge->consumed_at !== null || $challenge->cancelled_at !== null) {
                throw new DeviceChallengeException(DeviceChallengeFailure::Consumed);
            }

            if ($challenge->expiresAt()->isPast()) {
                $challenge->forceFill(['cancelled_at' => now()])->save();

                return DeviceChallengeFailure::Expired;
            }

            $user = $challenge->user()->lockForUpdate()->first();

            if (! $user instanceof User || ! $user->hasActiveAccount()) {
                throw new DeviceChallengeException(DeviceChallengeFailure::AccountUnavailable);
            }

            $challenge->forceFill(['consumed_at' => now()])->save();
            $previousDeviceLabel = $user->userSessions()->active()->latest('last_seen_at')->value('device_label');
            $revokedCount = $this->sessions->revokeAll($user, 'takeover');

            return new LoginChallengeResolution(
                $user,
                (bool) $challenge->remember,
                $revokedCount,
                is_string($previousDeviceLabel) ? $previousDeviceLabel : null,
            );
        }, 3);

        if ($result instanceof DeviceChallengeFailure) {
            throw new DeviceChallengeException($result);
        }

        return $result;
    }

    public function cancel(string $token): void
    {
        try {
            [$publicId, $secret] = $this->parts($token);
        } catch (DeviceChallengeException) {
            return;
        }

        DB::transaction(function () use ($publicId, $secret): void {
            $challenge = LoginChallenge::query()->where('public_id', $publicId)->lockForUpdate()->first();

            if ($challenge !== null
                && hash_equals($challenge->secret_digest, $this->metadata->hashRequired($secret))
                && $challenge->consumed_at === null
                && $challenge->cancelled_at === null) {
                $challenge->forceFill(['cancelled_at' => now()])->save();
            }
        }, 3);
    }

    /** @return array{string, string} */
    private function parts(string $token): array
    {
        $parts = explode('.', $token, 2);

        if (count($parts) !== 2 || ! Str::isUlid($parts[0]) || strlen($parts[1]) !== 43) {
            throw new DeviceChallengeException(DeviceChallengeFailure::Invalid);
        }

        return [$parts[0], $parts[1]];
    }
}
