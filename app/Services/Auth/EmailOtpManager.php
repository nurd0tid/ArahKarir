<?php

namespace App\Services\Auth;

use App\Enums\EmailOtpFailure;
use App\Enums\EmailVerificationEventStatus;
use App\Exceptions\EmailOtpException;
use App\Jobs\SendEmailVerificationOtp;
use App\Models\EmailVerificationEvent;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EmailOtpManager
{
    /** @return array{challenge_id: string, expires_at: string, resend_available_at: string} */
    public function issue(User $user, bool $isResend = false): array
    {
        if ($user->email_verified_at !== null) {
            throw new EmailOtpException(EmailOtpFailure::AlreadyVerified);
        }

        return Cache::lock($this->lockKey($user), 5)->block(3, function () use ($user, $isResend): array {
            if ($isResend && Cache::has($this->cooldownKey($user))) {
                throw new EmailOtpException(EmailOtpFailure::Cooldown, $this->cooldownSeconds());
            }

            if ($isResend) {
                $hourlyKey = $this->hourlyResendKey($user);
                Cache::add($hourlyKey, 0, 3600);

                if ((int) Cache::increment($hourlyKey) > (int) config('auth_otp.resend_limit_per_hour')) {
                    throw new EmailOtpException(EmailOtpFailure::RateLimited, 3600);
                }
            }

            $this->invalidateCurrentChallenge($user);

            $challengeId = (string) Str::ulid();
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expiresAt = now()->addSeconds($this->ttlSeconds());
            $event = new EmailVerificationEvent([
                'public_id' => $challengeId,
                'purpose' => 'registration',
                'status' => EmailVerificationEventStatus::Pending,
                'expires_at' => $expiresAt,
            ]);
            $event->user()->associate($user);
            $event->save();

            Cache::put($this->challengeKey($challengeId), [
                'user_public_id' => $user->public_id,
                'digest' => $this->digest($challengeId, $otp),
                'attempts' => 0,
                'expires_at' => $expiresAt->getTimestamp(),
            ], $this->ttlSeconds());
            Cache::put($this->currentKey($user), $challengeId, $this->ttlSeconds());
            Cache::put($this->cooldownKey($user), true, $this->cooldownSeconds());

            SendEmailVerificationOtp::dispatch(
                $user->public_id,
                $challengeId,
                Crypt::encryptString($otp),
                $expiresAt->toIso8601String(),
            )->afterCommit();

            return [
                'challenge_id' => $challengeId,
                'expires_at' => $expiresAt->toIso8601String(),
                'resend_available_at' => now()->addSeconds($this->cooldownSeconds())->toIso8601String(),
            ];
        });
    }

    public function currentChallengeId(User $user): ?string
    {
        $challengeId = Cache::get($this->currentKey($user));

        return is_string($challengeId) ? $challengeId : null;
    }

    public function verify(User $user, string $challengeId, string $otp): void
    {
        if ($user->email_verified_at !== null) {
            throw new EmailOtpException(EmailOtpFailure::AlreadyVerified);
        }

        $verifiedUser = Cache::lock($this->lockKey($user), 5)->block(3, function () use ($user, $challengeId, $otp): User {
            if (! hash_equals((string) Cache::get($this->currentKey($user), ''), $challengeId)) {
                throw new EmailOtpException(EmailOtpFailure::Expired);
            }

            $record = Cache::get($this->challengeKey($challengeId));

            if (! is_array($record) || ! isset($record['digest'], $record['attempts'], $record['expires_at'])) {
                throw new EmailOtpException(EmailOtpFailure::Expired);
            }

            if ((int) $record['expires_at'] <= now()->getTimestamp()) {
                $this->expireChallenge($user, $challengeId);
                throw new EmailOtpException(EmailOtpFailure::Expired);
            }

            if ((int) $record['attempts'] >= $this->maxAttempts()) {
                throw new EmailOtpException(EmailOtpFailure::AttemptsExceeded);
            }

            if (! hash_equals((string) $record['digest'], $this->digest($challengeId, $otp))) {
                $record['attempts'] = (int) $record['attempts'] + 1;
                EmailVerificationEvent::query()->where('public_id', $challengeId)->update([
                    'failed_attempts' => $record['attempts'],
                    'updated_at' => now(),
                ]);

                if ($record['attempts'] >= $this->maxAttempts()) {
                    EmailVerificationEvent::query()->where('public_id', $challengeId)->update([
                        'status' => EmailVerificationEventStatus::AttemptsExceeded->value,
                        'invalidated_at' => now(),
                        'updated_at' => now(),
                    ]);
                    Cache::forget($this->challengeKey($challengeId));
                    Cache::forget($this->currentKey($user));

                    throw new EmailOtpException(EmailOtpFailure::AttemptsExceeded);
                }

                $remainingTtl = max(1, (int) $record['expires_at'] - now()->getTimestamp());
                Cache::put($this->challengeKey($challengeId), $record, $remainingTtl);

                throw new EmailOtpException(EmailOtpFailure::Invalid);
            }

            $verified = DB::transaction(function () use ($user, $challengeId): User {
                $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

                if ($lockedUser->email_verified_at === null) {
                    $lockedUser->forceFill(['email_verified_at' => now()])->save();
                }

                EmailVerificationEvent::query()->where('public_id', $challengeId)->update([
                    'status' => EmailVerificationEventStatus::Verified->value,
                    'verified_at' => now(),
                    'updated_at' => now(),
                ]);

                return $lockedUser;
            });

            Cache::forget($this->challengeKey($challengeId));
            Cache::forget($this->currentKey($user));
            Cache::forget($this->cooldownKey($user));

            return $verified;
        });

        event(new Verified($verifiedUser));
    }

    private function invalidateCurrentChallenge(User $user): void
    {
        $current = Cache::get($this->currentKey($user));

        if (! is_string($current)) {
            return;
        }

        EmailVerificationEvent::query()->where('public_id', $current)->update([
            'status' => EmailVerificationEventStatus::Invalidated->value,
            'invalidated_at' => now(),
            'updated_at' => now(),
        ]);
        Cache::forget($this->challengeKey($current));
        Cache::forget($this->currentKey($user));
    }

    private function expireChallenge(User $user, string $challengeId): void
    {
        EmailVerificationEvent::query()->where('public_id', $challengeId)->update([
            'status' => EmailVerificationEventStatus::Invalidated->value,
            'invalidated_at' => now(),
            'updated_at' => now(),
        ]);
        Cache::forget($this->challengeKey($challengeId));
        Cache::forget($this->currentKey($user));
    }

    private function digest(string $challengeId, string $otp): string
    {
        return hash_hmac('sha256', $challengeId.'|'.$otp, (string) config('auth_otp.pepper'));
    }

    private function lockKey(User $user): string
    {
        return 'otp:email-verification:lock:'.$user->public_id;
    }

    private function currentKey(User $user): string
    {
        return 'otp:email-verification:current:'.$user->public_id;
    }

    private function challengeKey(string $challengeId): string
    {
        return 'otp:email-verification:challenge:'.$challengeId;
    }

    private function cooldownKey(User $user): string
    {
        return 'otp:email-verification:cooldown:'.$user->public_id;
    }

    private function hourlyResendKey(User $user): string
    {
        return 'otp:email-verification:resends:'.$user->public_id.':'.now()->format('YmdH');
    }

    private function ttlSeconds(): int
    {
        return (int) config('auth_otp.ttl_seconds');
    }

    private function cooldownSeconds(): int
    {
        return (int) config('auth_otp.resend_cooldown_seconds');
    }

    private function maxAttempts(): int
    {
        return (int) config('auth_otp.max_attempts');
    }
}
