<?php

namespace App\Http\Controllers\Api\V1\Learning;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Stage;
use App\Models\User;
use App\Services\Learning\LearningCatalogPresenter;
use App\Services\Member\ProfileCompletionResolver;
use App\Services\Season\MemberSeasonContextResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class StageResourceController extends Controller
{
    public function __invoke(Request $request, Stage $stage, MemberSeasonContextResolver $seasons, ProfileCompletionResolver $profiles, LearningCatalogPresenter $catalog, ApiResponse $api): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $activeSeason = $seasons->resolve($user)->activeSeason;
        abort_unless($activeSeason !== null && (int) $stage->season_id === (int) $activeSeason->getKey(), 404);
        $completion = $profiles->resolve($user, $user->memberProfile, $user->seasonPreference);
        $items = collect($catalog->resources($user, $stage, $completion->complete))->map->toSafeArray()->all();

        return $api->success($request, 'LEARNING_CATALOG_LISTED', 'Katalog modul tersedia.', [
            'stage' => ['id' => $stage->public_id, 'name' => $stage->name],
            'items' => $items,
        ]);
    }
}
