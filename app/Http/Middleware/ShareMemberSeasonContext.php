<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Season\MemberSeasonContextResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

final readonly class ShareMemberSeasonContext
{
    public function __construct(private MemberSeasonContextResolver $seasons) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $context = $this->seasons->resolve($user);
            View::share('memberSeasonOptions', $context->options);
            View::share('activeMemberSeason', $context->activeSeason);
        }

        return $next($request);
    }
}
