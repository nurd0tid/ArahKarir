<?php

use App\Actions\Blog\PublishScheduledBlogPosts;
use App\Actions\Commerce\ExpireCommerceAccess;
use App\Actions\Notifications\DispatchLiveClassReminders;
use App\Actions\Operations\RecordSchedulerHeartbeat;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(PublishScheduledBlogPosts::class)->execute())
    ->name('blog:publish-scheduled')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::call(fn () => app(ExpireCommerceAccess::class)->execute())
    ->name('commerce:expire-access')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::call(fn () => app(DispatchLiveClassReminders::class)->execute())
    ->name('notifications:live-class-reminders')
    ->everyMinute()
    ->onOneServer()
    ->withoutOverlapping();

Schedule::call(fn () => app(RecordSchedulerHeartbeat::class)->execute())
    ->name('operations:scheduler-heartbeat')
    ->everyMinute()
    ->onOneServer()
    ->withoutOverlapping();
