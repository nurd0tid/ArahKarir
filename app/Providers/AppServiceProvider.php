<?php

namespace App\Providers;

use App\Contracts\Commerce\PaymentGateway;
use App\Contracts\Media\ProfilePhotoStorage;
use App\Contracts\Media\ProtectedVideoUrlGenerator;
use App\Contracts\Season\SeasonEntitlementChecker;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Policies\UserAccessPolicy;
use App\Services\Commerce\DuitkuPaymentGateway;
use App\Services\Commerce\EntitlementResolver;
use App\Services\Commerce\SandboxPaymentGateway;
use App\Services\Media\CloudinaryProfilePhotoStorage;
use App\Services\Media\CloudinaryProtectedVideoUrlGenerator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ProfilePhotoStorage::class, CloudinaryProfilePhotoStorage::class);
        $this->app->bind(ProtectedVideoUrlGenerator::class, CloudinaryProtectedVideoUrlGenerator::class);
        $this->app->bind(PaymentGateway::class, function ($app): PaymentGateway {
            return match ((string) config('commerce.default_provider')) {
                'duitku' => $app->make(DuitkuPaymentGateway::class),
                'sandbox' => $app->make(SandboxPaymentGateway::class),
                default => throw new \RuntimeException('Payment provider is not supported.'),
            };
        });
        $this->app->bind(SeasonEntitlementChecker::class, EntitlementResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment(['staging', 'production']) && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Gate::policy(User::class, UserAccessPolicy::class);
        RateLimiter::for('live-class-join', function (Request $request): Limit {
            $key = $request->user() instanceof User ? (string) $request->user()->public_id : (string) $request->ip();

            return Limit::perMinute(10)->by($key)->response(function (Request $request, array $headers) {
                if ($request->expectsJson()) {
                    return app(ApiResponse::class)->error($request, 'LIVE_CLASS_JOIN_RATE_LIMITED', 'Terlalu banyak percobaan bergabung. Coba lagi sebentar.', 429)->withHeaders($headers);
                }

                return to_route('member.live-classes.index')->with(['toast_type' => 'warning', 'toast_message' => 'Terlalu banyak percobaan bergabung. Coba lagi sebentar.', 'toast_code' => 'LIVE_CLASS_JOIN_RATE_LIMITED'])->withHeaders($headers);
            });
        });
        RateLimiter::for('question-report', function (Request $request): Limit {
            $key = $request->user() instanceof User ? (string) $request->user()->public_id : (string) $request->ip();

            return Limit::perMinute(5)->by($key)->response(fn (Request $request, array $headers) => app(ApiResponse::class)
                ->error($request, 'QUESTION_REPORT_RATE_LIMITED', 'Terlalu banyak laporan. Coba lagi sebentar.', 429)
                ->withHeaders($headers));
        });
    }
}
