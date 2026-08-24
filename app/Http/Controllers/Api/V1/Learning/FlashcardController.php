<?php

namespace App\Http\Controllers\Api\V1\Learning;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\FlashcardDeck;
use App\Models\User;
use App\Services\Learning\FlashcardCatalogService;
use App\Services\Season\MemberSeasonContextResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class FlashcardController extends Controller
{
    public function index(Request $request, MemberSeasonContextResolver $seasons, FlashcardCatalogService $flashcards, ApiResponse $api): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $season = $seasons->resolve($user)->activeSeason;
        abort_if($season === null, 404);
        $category = trim($request->string('category')->toString());

        return $api->success($request, 'FLASHCARD_DECKS_LISTED', 'Katalog flashcard tersedia.', [
            'categories' => $flashcards->categories($season),
            'items' => collect($flashcards->decks($user, $season, $category !== '' ? $category : null))->map->toSafeArray()->all(),
        ]);
    }

    public function cards(Request $request, FlashcardDeck $deck, MemberSeasonContextResolver $seasons, FlashcardCatalogService $flashcards, ApiResponse $api): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $season = $seasons->resolve($user)->activeSeason;
        abort_unless($season !== null && (int) $deck->season_id === (int) $season->getKey(), 404);
        $deck->loadMissing(['category', 'requiredFeature']);

        if (! $flashcards->mayRead($user, $deck)) {
            return $api->error($request, 'ENTITLEMENT_MISSING', 'Paket yang sesuai diperlukan.', 403);
        }

        $items = collect($flashcards->visibleCards($user, $deck))->map->toSafeArray()->all();

        return $api->success($request, 'FLASHCARDS_LISTED', 'Flashcard tersedia.', [
            'deck' => ['id' => $deck->public_id, 'title' => $deck->title, 'category' => $deck->category->name],
            'access' => $flashcards->hasFullAccess($user, $deck) ? 'full' : 'preview',
            'items' => $items,
        ]);
    }
}
