<?php

namespace App\Http\Controllers\Member;

use App\Enums\LiveClassStatus;
use App\Exceptions\LiveClassJoinDenied;
use App\Http\Controllers\Controller;
use App\Http\Requests\Member\LiveClassCalendarRequest;
use App\Models\LiveClass;
use App\Models\Season;
use App\Models\User;
use App\Services\Learning\LiveClassCatalogService;
use App\Services\Learning\LiveClassJoinService;
use App\Services\Season\MemberSeasonContextResolver;
use App\Support\Http\RequestContext;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MemberLiveClassController extends Controller
{
    public function index(LiveClassCalendarRequest $request, MemberSeasonContextResolver $seasons, LiveClassCatalogService $catalog): View
    {
        [$user, $season] = $this->context($request, $seasons);
        $validated = $request->validated();
        $month = CarbonImmutable::createFromFormat('!Y-m', (string) ($validated['month'] ?? now()->format('Y-m')), config('app.timezone'));
        $classes = collect($catalog->classes($user, $season));
        $stageOptions = $classes->pluck('stageName')->filter()->unique()->sort()->values()->all();
        $stage = trim((string) ($validated['stage'] ?? ''));
        if ($stage !== '') {
            $classes = $classes->where('stageName', $stage)->values();
        }
        $selectedDate = (string) ($validated['date'] ?? '');
        if ($selectedDate === '' || ! str_starts_with($selectedDate, $month->format('Y-m'))) {
            $firstClassInMonth = $classes->first(fn ($class): bool => str_starts_with((string) $class->dateKey, $month->format('Y-m')));
            $selectedDate = $firstClassInMonth === null || $firstClassInMonth->dateKey === null
                ? $month->format('Y-m-d')
                : $firstClassInMonth->dateKey;
        }

        return view('member.live-classes.index', [
            'title' => 'Live Class',
            'classes' => $classes->all(),
            'calendarMonth' => $month,
            'selectedDate' => $selectedDate,
            'selectedStage' => $stage,
            'stageOptions' => $stageOptions,
        ]);
    }

    public function show(Request $request, LiveClass $liveClass, MemberSeasonContextResolver $seasons, LiveClassCatalogService $catalog): View
    {
        [$user, $season] = $this->context($request, $seasons);
        abort_unless((int) $liveClass->season_id === (int) $season->getKey(), 404);
        abort_if($liveClass->statusValue() === LiveClassStatus::Draft, 404);
        $liveClass->loadMissing(['stage', 'mentor', 'requiredFeature']);

        return view('member.live-classes.show', ['title' => (string) $liveClass->title, 'class' => $catalog->card($user, $liveClass)]);
    }

    public function join(Request $request, LiveClass $liveClass, MemberSeasonContextResolver $seasons, LiveClassJoinService $joins, RequestContext $context): RedirectResponse
    {
        [$user, $season] = $this->context($request, $seasons);
        abort_unless((int) $liveClass->season_id === (int) $season->getKey(), 404);
        abort_if($liveClass->statusValue() === LiveClassStatus::Draft, 404);
        $liveClass->loadMissing('requiredFeature');

        try {
            return redirect()->away($joins->redirectUrl($user, $liveClass, $context->requestId($request)));
        } catch (LiveClassJoinDenied $exception) {
            $target = $exception->errorCode === 'LIVE_CLASS_SUBSCRIPTION_REQUIRED' ? 'member.packages.index' : 'member.live-classes.show';
            $parameters = $target === 'member.live-classes.show' ? [$liveClass] : [];

            return to_route($target, $parameters)->with(['toast_type' => $exception->status === 403 ? 'warning' : 'info', 'toast_message' => $exception->getMessage(), 'toast_code' => $exception->errorCode]);
        }
    }

    public function redirect(Request $request, LiveClass $liveClass, MemberSeasonContextResolver $seasons, LiveClassJoinService $joins, RequestContext $context): RedirectResponse
    {
        [$user, $season] = $this->context($request, $seasons);
        abort_unless((int) $liveClass->season_id === (int) $season->getKey(), 404);
        abort_if($liveClass->statusValue() === LiveClassStatus::Draft, 404);
        $liveClass->loadMissing('requiredFeature');

        try {
            return redirect()->away($joins->redirectUrl($user, $liveClass, $context->requestId($request), 'api'));
        } catch (LiveClassJoinDenied $exception) {
            return to_route('member.live-classes.show', $liveClass)->with(['toast_type' => 'info', 'toast_message' => $exception->getMessage(), 'toast_code' => $exception->errorCode]);
        }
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
