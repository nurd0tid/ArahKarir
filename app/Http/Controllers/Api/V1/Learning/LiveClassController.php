<?php

namespace App\Http\Controllers\Api\V1\Learning;

use App\Enums\LiveClassStatus;
use App\Exceptions\LiveClassJoinDenied;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\LiveClass;
use App\Models\Season;
use App\Models\User;
use App\Services\Learning\LiveClassCatalogService;
use App\Services\Learning\LiveClassJoinService;
use App\Services\Season\MemberSeasonContextResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

final class LiveClassController extends Controller
{
    public function index(Request $request, MemberSeasonContextResolver $seasons, LiveClassCatalogService $catalog, ApiResponse $api): JsonResponse
    {
        [$user, $season] = $this->context($request, $seasons);

        return $api->success($request, 'LIVE_CLASSES_LISTED', 'Jadwal Live Class tersedia.', ['items' => collect($catalog->classes($user, $season))->map->toSafeArray()->all()]);
    }

    public function show(Request $request, LiveClass $liveClass, MemberSeasonContextResolver $seasons, LiveClassCatalogService $catalog, ApiResponse $api): JsonResponse
    {
        [$user, $season] = $this->context($request, $seasons);
        abort_unless((int) $liveClass->season_id === (int) $season->getKey(), 404);
        if ($liveClass->statusValue() === LiveClassStatus::Draft) {
            return $api->error($request, 'LIVE_CLASS_NOT_FOUND', 'Live Class tidak ditemukan.', 404);
        }
        $liveClass->loadMissing(['stage', 'mentor', 'requiredFeature']);

        return $api->success($request, 'LIVE_CLASS_DETAIL', 'Detail Live Class tersedia.', $catalog->card($user, $liveClass)->toSafeArray());
    }

    public function join(Request $request, LiveClass $liveClass, MemberSeasonContextResolver $seasons, LiveClassJoinService $joins, ApiResponse $api): JsonResponse
    {
        [$user, $season] = $this->context($request, $seasons);
        abort_unless((int) $liveClass->season_id === (int) $season->getKey(), 404);
        $liveClass->loadMissing('requiredFeature');

        try {
            $joins->authorize($user, $liveClass);
        } catch (LiveClassJoinDenied $exception) {
            return $api->error($request, $exception->errorCode, $exception->getMessage(), $exception->status);
        }

        $ttl = max(15, (int) config('learning.live_class_internal_join_ttl_seconds', 60));
        $url = URL::temporarySignedRoute('member.live-classes.redirect', now()->addSeconds($ttl), ['liveClass' => $liveClass], absolute: false);

        return $api->success($request, 'LIVE_CLASS_JOIN_GRANTED', 'Akses kelas diberikan.', ['redirect_url' => $url]);
    }

    /** @return array{User, Season} */
    private function context(Request $request, MemberSeasonContextResolver $seasons): array
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $season = $seasons->resolve($user)->activeSeason;
        abort_if($season === null, 404);

        return [$user, $season];
    }
}
