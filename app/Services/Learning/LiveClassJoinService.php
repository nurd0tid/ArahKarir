<?php

namespace App\Services\Learning;

use App\Enums\LiveClassState;
use App\Exceptions\LiveClassJoinDenied;
use App\Models\LiveClass;
use App\Models\LiveClassJoinEvent;
use App\Models\LiveClassSecret;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class LiveClassJoinService
{
    public function __construct(private LiveClassStateResolver $states, private LiveClassCatalogService $catalog) {}

    public function authorize(User $user, LiveClass $liveClass): LiveClassState
    {
        $state = $this->states->resolve($liveClass);
        if ($state === LiveClassState::Draft) {
            throw new LiveClassJoinDenied('LIVE_CLASS_NOT_FOUND', 'Live Class tidak ditemukan.', 404);
        }
        if ($state === LiveClassState::Cancelled) {
            throw new LiveClassJoinDenied('LIVE_CLASS_CANCELLED', 'Kelas telah dibatalkan.', 409);
        }
        if ($state === LiveClassState::Ended) {
            throw new LiveClassJoinDenied('LIVE_CLASS_ENDED', 'Kelas telah berakhir.', 409);
        }
        if (! $this->catalog->entitled($user, $liveClass)) {
            throw new LiveClassJoinDenied('LIVE_CLASS_SUBSCRIPTION_REQUIRED', 'Paket yang sesuai diperlukan untuk bergabung.', 403);
        }
        if (! in_array($state, [LiveClassState::Upcoming, LiveClassState::Live], true)
            || now()->lessThan($liveClass->join_window_open_at)
            || now()->greaterThanOrEqualTo($liveClass->join_window_close_at)) {
            throw new LiveClassJoinDenied('LIVE_CLASS_NOT_OPEN', 'Jendela bergabung belum dibuka.', 409);
        }

        return $state;
    }

    public function redirectUrl(User $user, LiveClass $liveClass, string $requestId, string $source = 'web'): string
    {
        $this->authorize($user, $liveClass);
        $secret = LiveClassSecret::query()->whereBelongsTo($liveClass, 'liveClass')->firstOrFail();
        $url = (string) $secret->join_url_encrypted;
        $parts = parse_url($url);
        abort_unless(($parts['scheme'] ?? null) === 'https' && is_string($parts['host'] ?? null), 503);

        DB::transaction(function () use ($user, $liveClass, $requestId, $source): void {
            $timestamp = now();
            DB::table('live_class_attendees')->insertOrIgnore([
                'live_class_id' => $liveClass->getKey(), 'user_id' => $user->getKey(),
                'first_join_at' => $timestamp, 'last_join_at' => $timestamp, 'join_count' => 0,
                'attendance_status' => 'join_redirected', 'created_at' => $timestamp, 'updated_at' => $timestamp,
            ]);
            DB::table('live_class_attendees')->where('live_class_id', $liveClass->getKey())->where('user_id', $user->getKey())->lockForUpdate()->update([
                'last_join_at' => $timestamp, 'join_count' => DB::raw('join_count + 1'), 'attendance_status' => 'join_redirected', 'updated_at' => $timestamp,
            ]);
            LiveClassJoinEvent::query()->create(['live_class_id' => $liveClass->getKey(), 'user_id' => $user->getKey(), 'request_id' => $requestId, 'source' => $source, 'redirected_at' => $timestamp]);
        });

        return $url;
    }
}
