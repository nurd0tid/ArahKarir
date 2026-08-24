<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Season;
use App\Models\User;
use App\Services\Season\SeasonAccessResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MemberSeasonContextController extends Controller
{
    public function __invoke(
        Request $request,
        string $season,
        SeasonAccessResolver $access,
        ApiResponse $api,
    ): View|JsonResponse|RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $program = Season::query()->where('public_id', $season)->first();

        if (! $program instanceof Season || ! $access->resolve($user, $program)->visible) {
            if ($request->expectsJson()) {
                return $api->error($request, 'SEASON_NOT_VISIBLE', 'Season tidak tersedia.', 404);
            }

            abort(404);
        }

        if (! $access->resolve($user, $program)->allowed) {
            $route = route('member.packages.season', $program->public_id);

            if ($request->expectsJson()) {
                return $api->error($request, 'SEASON_ENTITLEMENT_REQUIRED', 'Paket untuk season ini diperlukan.', 403, data: [
                    'action' => 'view_package', 'route' => $route,
                ]);
            }

            return redirect($route)->with('toast_message', 'Season ini memerlukan paket yang sesuai.');
        }

        return view('member.seasons.show', ['title' => $program->name, 'season' => $program]);
    }
}
