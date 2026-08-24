<?php

namespace App\Http\Controllers\Member;

use App\Enums\LearningContentStatus;
use App\Http\Controllers\Controller;
use App\Models\LearningGroup;
use App\Models\LearningGroupJoinEvent;
use App\Models\LearningGroupSecret;
use App\Models\User;
use App\Services\Learning\LearningGroupAccessService;
use App\Services\Season\MemberSeasonContextResolver;
use App\Support\Http\RequestContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MemberLearningGroupController extends Controller
{
    public function index(Request $request, MemberSeasonContextResolver $seasons, LearningGroupAccessService $groups): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $season = $seasons->resolve($user)->activeSeason;
        abort_if($season === null, 404);

        return view('member.groups.index', [
            'title' => 'Grup Belajar',
            'groups' => $groups->groups($user, $season),
        ]);
    }

    public function join(Request $request, LearningGroup $group, MemberSeasonContextResolver $seasons, LearningGroupAccessService $groups, RequestContext $context): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $season = $seasons->resolve($user)->activeSeason;
        abort_unless($season !== null && (int) $group->season_id === (int) $season->getKey(), 404);
        abort_unless($group->statusValue() === LearningContentStatus::Published, 404);
        $group->loadMissing('requiredFeature');

        if (! $groups->allowed($user, $group)) {
            return to_route('member.packages.index')->with('toast_message', 'Grup premium memerlukan paket yang sesuai.');
        }

        $secret = LearningGroupSecret::query()->whereBelongsTo($group, 'group')->firstOrFail();
        $inviteUrl = (string) $secret->invite_url_encrypted;
        $parts = parse_url($inviteUrl);
        abort_unless(($parts['scheme'] ?? null) === 'https' && is_string($parts['host'] ?? null), 503);

        LearningGroupJoinEvent::query()->create([
            'user_id' => $user->getKey(),
            'learning_group_id' => $group->getKey(),
            'request_id' => $context->requestId($request),
            'joined_at' => now(),
        ]);

        return redirect()->away($inviteUrl);
    }
}
