<?php

namespace App\Http\Controllers\Api\V1\Learning;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Learning\LearningGroupAccessService;
use App\Services\Season\MemberSeasonContextResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LearningGroupController extends Controller
{
    public function __invoke(Request $request, MemberSeasonContextResolver $seasons, LearningGroupAccessService $groups, ApiResponse $api): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $season = $seasons->resolve($user)->activeSeason;
        abort_if($season === null, 404);

        return $api->success($request, 'LEARNING_GROUPS_LISTED', 'Pilihan grup belajar tersedia.', [
            'items' => collect($groups->groups($user, $season))->map->toSafeArray()->all(),
        ]);
    }
}
