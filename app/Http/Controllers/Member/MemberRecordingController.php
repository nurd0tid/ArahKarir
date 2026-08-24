<?php

namespace App\Http\Controllers\Member;

use App\Contracts\Media\ProtectedVideoUrlGenerator;
use App\Enums\VideoLessonStatus;
use App\Enums\VideoProvider;
use App\Exceptions\ProtectedVideoUnavailable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Member\UpdateVideoProgressRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Season;
use App\Models\User;
use App\Models\VideoLesson;
use App\Models\VideoProgress;
use App\Services\Learning\VideoLessonAccessService;
use App\Services\Media\YouTubeEmbedUrl;
use App\Services\Season\MemberSeasonContextResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class MemberRecordingController extends Controller
{
    public function index(Request $request, MemberSeasonContextResolver $seasons, VideoLessonAccessService $access): View
    {
        [$user, $season] = $this->context($request, $seasons);

        return view('member.recordings.index', ['title' => 'Rekaman Live Class', 'videos' => $access->videos($user, $season)]);
    }

    public function show(Request $request, VideoLesson $recording, MemberSeasonContextResolver $seasons, VideoLessonAccessService $access, YouTubeEmbedUrl $youtube): Response|RedirectResponse
    {
        [$user, $season] = $this->context($request, $seasons);
        abort_unless((int) $recording->season_id === (int) $season->getKey() && $recording->statusValue() === VideoLessonStatus::Published, 404);
        $recording->loadMissing(['stage', 'requiredFeature']);
        if (! $access->allowed($user, $recording)) {
            return to_route('member.packages.index')->with('toast_message', 'Paket yang sesuai diperlukan untuk menonton rekaman.');
        }

        $embedUrl = $recording->providerValue() === VideoProvider::YouTube ? $youtube->forVideoId((string) $recording->provider_asset_id) : null;
        $progress = VideoProgress::query()->where('user_id', $user->getKey())->where('video_lesson_id', $recording->getKey())->first();

        return response()->view('member.recordings.show', ['title' => (string) $recording->title, 'recording' => $recording, 'embedUrl' => $embedUrl, 'progress' => $progress])
            ->header('Content-Security-Policy', "frame-src 'self' https://www.youtube-nocookie.com");
    }

    public function protectedAccess(Request $request, VideoLesson $recording, MemberSeasonContextResolver $seasons, VideoLessonAccessService $access, ProtectedVideoUrlGenerator $generator): RedirectResponse
    {
        [$user, $season] = $this->context($request, $seasons);
        abort_unless((int) $recording->season_id === (int) $season->getKey() && $recording->statusValue() === VideoLessonStatus::Published && $recording->providerValue() === VideoProvider::Cloudinary, 404);
        $recording->loadMissing('requiredFeature');
        if (! $access->allowed($user, $recording)) {
            return to_route('member.packages.index')->with('toast_message', 'Paket yang sesuai diperlukan.');
        }
        try {
            return redirect()->away($generator->temporaryUrl($recording));
        } catch (ProtectedVideoUnavailable) {
            return to_route('member.recordings.show', $recording)->with(['toast_type' => 'error', 'toast_message' => 'Video terlindungi belum dapat diputar.', 'toast_code' => 'VIDEO_PROVIDER_UNAVAILABLE']);
        }
    }

    public function progress(UpdateVideoProgressRequest $request, VideoLesson $recording, VideoLessonAccessService $access, ApiResponse $api): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $recording->loadMissing('requiredFeature');
        if (! $access->allowed($user, $recording)) {
            return $api->error($request, 'RECORDING_SUBSCRIPTION_REQUIRED', 'Paket yang sesuai diperlukan.', 403);
        }
        abort_unless((bool) $recording->progress_enabled, 404);
        $data = $request->validated();
        $position = min((int) $data['position_seconds'], (int) ($recording->duration_seconds ?? 86400));
        $item = VideoProgress::query()->updateOrCreate(['user_id' => $user->getKey(), 'video_lesson_id' => $recording->getKey()], ['last_position_seconds' => $position, 'watched_seconds' => (int) $data['watched_seconds'], 'completed_at' => $data['event'] === 'ended' ? now() : null]);

        return $api->success($request, 'VIDEO_PROGRESS_SAVED', 'Progres video tersimpan.', ['position_seconds' => $item->last_position_seconds, 'completed' => $item->completed_at !== null]);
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
