<?php

namespace App\Providers;

use App\Actions\Auth\DetectActiveDeviceConflict;
use App\Actions\Auth\RecordAuthenticatedSession;
use App\Actions\Auth\ResetUserPassword;
use App\Enums\RoleName;
use App\Http\Responses\AuthLoginResponse;
use App\Http\Responses\GenericPasswordResetLinkResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, AuthLoginResponse::class);
        $this->app->singleton(FailedPasswordResetLinkRequestResponse::class, GenericPasswordResetLinkResponse::class);
        $this->app->singleton(SuccessfulPasswordResetLinkRequestResponse::class, GenericPasswordResetLinkResponse::class);
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', [
            'request' => $request,
            'token' => (string) $request->route('token'),
        ]));
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::authenticateThrough(fn (): array => [
            CanonicalizeUsername::class,
            AttemptToAuthenticate::class,
            DetectActiveDeviceConflict::class,
            PrepareAuthenticatedSession::class,
            RecordAuthenticatedSession::class,
        ]);

        Fortify::authenticateUsing(function (Request $request): ?User {
            $email = mb_strtolower(trim($request->string('email')->toString()));
            $user = User::query()->where('email', $email)->first();

            if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
                return null;
            }

            if (! $user->hasActiveAccount()) {
                return null;
            }

            if ($request->string('login_context')->toString() === 'backoffice' && ! $user->hasAnyRole([
                RoleName::Superadmin->value,
                RoleName::Admin->value,
                RoleName::Staff->value,
                RoleName::CustomerService->value,
            ])) {
                return null;
            }

            return $user;
        });

        RateLimiter::for('registration', function (Request $request): Limit {
            return Limit::perHour(5)->by($request->ip());
        });

        RateLimiter::for('otp-verify', function (Request $request): Limit {
            return Limit::perMinute(10)->by(($request->user()?->getAuthIdentifier() ?? 'guest').'|'.$request->ip());
        });

        RateLimiter::for('otp-resend', function (Request $request): Limit {
            return Limit::perMinute(6)->by(($request->user()?->getAuthIdentifier() ?? 'guest').'|'.$request->ip());
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $key = Str::transliterate(mb_strtolower($request->string('email')->toString()).'|'.$request->ip());

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('password-reset-link', function (Request $request): Limit {
            $key = Str::transliterate(mb_strtolower($request->string('email')->toString()).'|'.$request->ip());

            return Limit::perMinute(3)->by($key);
        });

    }
}
