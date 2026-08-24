<?php

namespace App\Http\Controllers\Member;

use App\Actions\Member\SelectActiveSeason;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Season;
use App\Models\User;
use App\Services\Season\SeasonAccessResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MemberSeasonController extends Controller
{
    public function activate(
        Request $request,
        string $season,
        SeasonAccessResolver $access,
        SelectActiveSeason $select,
        ApiResponse $api,
    ): JsonResponse|RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $program = Season::query()->where('public_id', $season)->first();

        if (! $program instanceof Season) {
            return $this->notVisible($request, $api);
        }

        $decision = $access->resolve($user, $program);

        if (! $decision->visible) {
            return $this->notVisible($request, $api);
        }

        if (! $decision->allowed) {
            $packageRoute = route('member.packages.season', $program->public_id);

            if ($request->expectsJson()) {
                return $api->error(
                    request: $request,
                    code: 'SEASON_ENTITLEMENT_REQUIRED',
                    message: 'Paket untuk season ini diperlukan.',
                    status: 403,
                    data: ['action' => 'view_package', 'route' => $packageRoute],
                );
            }

            return redirect($packageRoute)->with([
                'toast_type' => 'warning',
                'toast_message' => 'Pilih paket yang sesuai untuk membuka season historis ini.',
            ]);
        }

        $select->execute($user, $program);

        if ($request->expectsJson()) {
            return $api->success(
                request: $request,
                code: 'SEASON_ACTIVE_UPDATED',
                message: 'Season aktif diperbarui.',
                data: ['season' => ['id' => $program->public_id, 'name' => $program->name]],
            );
        }

        return to_route('member.dashboard')->with([
            'toast_type' => 'success',
            'toast_message' => "Season aktif diubah ke {$program->name}.",
        ]);
    }

    private function notVisible(Request $request, ApiResponse $api): JsonResponse
    {
        if ($request->expectsJson()) {
            return $api->error($request, 'SEASON_NOT_VISIBLE', 'Season tidak tersedia.', 404);
        }

        abort(404);
    }
}
