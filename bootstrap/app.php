<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnforceTrackedSession;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureBackofficeAccess;
use App\Http\Middleware\EnsureInternalHealthAccess;
use App\Http\Middleware\EnsureVerifiedMemberEmail;
use App\Http\Middleware\RequireCompleteProfile;
use App\Http\Middleware\ShareMemberSeasonContext;
use App\Http\Responses\ApiExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->redirectGuestsTo('/login');
        $middleware->web(append: [EnforceTrackedSession::class]);
        $middleware->alias([
            'account.active' => EnsureActiveAccount::class,
            'backoffice' => EnsureBackofficeAccess::class,
            'health.internal' => EnsureInternalHealthAccess::class,
            'member.verified' => EnsureVerifiedMemberEmail::class,
            'profile.complete' => RequireCompleteProfile::class,
            'member.season.context' => ShareMemberSeasonContext::class,
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
        $middleware->append([AssignRequestId::class, AddSecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $throwable, Request $request) {
            if ($throwable instanceof HttpResponseException) {
                return $throwable->getResponse();
            }

            if (! ($request->is('api/*') || $request->expectsJson())) {
                return null;
            }

            return app(ApiExceptionRenderer::class)->render($request, $throwable);
        });
    })->create();
