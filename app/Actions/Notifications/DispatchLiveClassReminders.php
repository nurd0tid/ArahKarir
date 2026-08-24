<?php

namespace App\Actions\Notifications;

use App\Enums\AccountStatus;
use App\Enums\LiveClassStatus;
use App\Enums\TransactionalMailType;
use App\Models\LiveClass;
use App\Models\User;
use App\Services\Commerce\EntitlementResolver;
use App\Services\Notifications\TransactionalMailDispatcher;

final readonly class DispatchLiveClassReminders
{
    public function __construct(private EntitlementResolver $entitlements, private TransactionalMailDispatcher $mail) {}

    public function execute(): int
    {
        if (! config('notifications.live_class_reminders_enabled')) {
            return 0;
        }

        $dispatched = 0;
        foreach (config('notifications.live_class_reminder_minutes', [1440, 60]) as $minutes) {
            $target = now()->addMinutes((int) $minutes);
            $classes = LiveClass::query()->where('status', LiveClassStatus::Scheduled)->whereNotNull('published_at')->whereBetween('starts_at', [$target->copy()->subSeconds(30), $target->copy()->addSeconds(30)])->get();
            foreach ($classes as $liveClass) {
                User::query()->whereNotNull('email_verified_at')->where('account_status', AccountStatus::Active)->whereHas('seasonPreference', fn ($query) => $query->where('season_id', $liveClass->season_id))->chunkById(200, function ($users) use ($liveClass, $minutes, &$dispatched): void {
                    foreach ($users as $user) {
                        if (! $liveClass->is_free && ($liveClass->requiredFeature === null || ! $this->entitlements->allows($user, $liveClass->requiredFeature->key))) {
                            continue;
                        }
                        $delivery = $this->mail->dispatch($user, TransactionalMailType::LiveClassReminder, 'live-class:'.$liveClass->getKey().':user:'.$user->getKey().':minutes:'.$minutes, ['class_title' => (string) $liveClass->title, 'starts_at' => $liveClass->starts_at->toIso8601String(), 'minutes_before' => (int) $minutes, 'detail_url' => route('member.live-classes.show', $liveClass)]);
                        if ($delivery->wasRecentlyCreated) {
                            $dispatched++;
                        }
                    }
                });
            }
        }

        return $dispatched;
    }
}
