<?php

namespace App\Services\Learning;

use App\Data\Learning\VideoLessonCard;
use App\Enums\VideoLessonStatus;
use App\Models\Season;
use App\Models\User;
use App\Models\VideoLesson;
use App\Models\VideoProgress;
use App\Services\Commerce\EntitlementResolver;

final readonly class VideoLessonAccessService
{
    public function __construct(private EntitlementResolver $entitlements) {}

    public function allowed(User $user, VideoLesson $video): bool
    {
        return (bool) $video->is_free || ($video->requiredFeature !== null && $this->entitlements->allows($user, (string) $video->requiredFeature->key));
    }

    /** @return list<VideoLessonCard> */
    public function videos(User $user, Season $season): array
    {
        $progress = VideoProgress::query()->where('user_id', $user->getKey())->get()->keyBy('video_lesson_id');

        return VideoLesson::query()->whereBelongsTo($season)->whereIn('status', [VideoLessonStatus::Processing, VideoLessonStatus::Published])->with(['stage', 'requiredFeature'])->orderBy('display_order')->get()->map(function (VideoLesson $video) use ($user, $progress): VideoLessonCard {
            $allowed = $this->allowed($user, $video);
            $published = $video->statusValue() === VideoLessonStatus::Published;
            $item = $progress->get($video->getKey());
            $percent = $video->duration_seconds && $item ? min(100, (int) floor(((int) $item->last_position_seconds / (int) $video->duration_seconds) * 100)) : 0;

            return new VideoLessonCard((string) $video->public_id, (string) $video->title, (string) $video->description, (string) $video->stage->name, $video->providerValue()->value, $video->statusValue()->value, ! $published ? 'processing' : ($allowed ? ((bool) $video->is_free ? 'available_free' : 'available_premium') : 'locked_subscription'), ! $published ? 'Sedang diproses' : ($allowed ? 'Tonton rekaman' : 'Beli paket'), ! $published ? null : ($allowed ? route('member.recordings.show', $video) : route('member.packages.index')), $video->duration_seconds, $percent);
        })->all();
    }
}
