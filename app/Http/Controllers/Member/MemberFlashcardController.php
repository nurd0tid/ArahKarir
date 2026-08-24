<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\FlashcardDeck;
use App\Models\User;
use App\Services\Learning\FlashcardCatalogService;
use App\Services\Season\MemberSeasonContextResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MemberFlashcardController extends Controller
{
    public function index(Request $request, MemberSeasonContextResolver $seasons, FlashcardCatalogService $flashcards): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $season = $seasons->resolve($user)->activeSeason;
        abort_if($season === null, 404);
        $category = trim($request->string('category')->toString());

        return view('member.flashcards.index', [
            'title' => 'Flashcard',
            'categories' => $flashcards->categories($season),
            'decks' => $flashcards->decks($user, $season, $category !== '' ? $category : null),
            'selectedCategory' => $category,
        ]);
    }

    public function show(Request $request, FlashcardDeck $deck, MemberSeasonContextResolver $seasons, FlashcardCatalogService $flashcards): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $season = $seasons->resolve($user)->activeSeason;
        abort_unless($season !== null && (int) $deck->season_id === (int) $season->getKey(), 404);
        $deck->loadMissing(['category', 'requiredFeature']);

        if (! $flashcards->mayRead($user, $deck)) {
            return to_route('member.packages.index')->with('toast_message', 'Paket yang sesuai diperlukan untuk membuka flashcard ini.');
        }

        return view('member.flashcards.show', [
            'title' => (string) $deck->title,
            'deck' => $deck,
            'cards' => $flashcards->visibleCards($user, $deck),
            'fullAccess' => $flashcards->hasFullAccess($user, $deck),
        ]);
    }
}
