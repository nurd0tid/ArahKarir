<?php

namespace App\Http\Controllers\Member;

use App\Enums\LearningResourceStatus;
use App\Http\Controllers\Controller;
use App\Models\LearningResource;
use App\Models\User;
use App\Services\Learning\LearningCatalogPresenter;
use App\Services\Season\MemberSeasonContextResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MemberLearningResourceController extends Controller
{
    public function __invoke(Request $request, LearningResource $learningResource, MemberSeasonContextResolver $seasons, LearningCatalogPresenter $catalog): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $activeSeason = $seasons->resolve($user)->activeSeason;
        abort_unless($activeSeason !== null && (int) $learningResource->season_id === (int) $activeSeason->getKey(), 404);

        if ($learningResource->statusValue() === LearningResourceStatus::Upcoming) {
            return to_route('member.learning.stages.show', $learningResource->stage)->with('toast_message', 'Modul ini belum dibuka. Jadwal publik tetap dapat dilihat.');
        }
        if (! $catalog->allowed($user, $learningResource)) {
            return to_route('member.packages.index')->with('toast_message', 'Paket yang sesuai diperlukan untuk membuka modul ini.');
        }

        return view('member.learning.resource-shell', [
            'title' => (string) $learningResource->title,
            'resource' => $learningResource,
            'stage' => $learningResource->stage,
        ]);
    }
}
