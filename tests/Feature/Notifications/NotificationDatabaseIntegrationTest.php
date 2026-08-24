<?php

use App\Actions\Notifications\DispatchLiveClassReminders;
use App\Enums\TransactionalMailType;
use App\Jobs\SendTransactionalMail;
use App\Mail\TransactionalMail;
use App\Models\LiveClass;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\Notifications\TransactionalMailDispatcher;
use Database\Seeders\LiveClassDemoSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    if (filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL)) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(LiveClassDemoSeeder::class);
    }
});

it('migrates and rolls back the notification ledger cleanly', function () {
    expect(Schema::hasTable('notification_deliveries'))->toBeTrue();
    $this->artisan('migrate:rollback', ['--path' => 'database/migrations/2026_08_24_217000_create_notification_deliveries_table.php'])->assertSuccessful();
    expect(Schema::hasTable('notification_deliveries'))->toBeFalse();
    $this->artisan('migrate')->assertSuccessful();
    expect(Schema::hasTable('notification_deliveries'))->toBeTrue();
})->skip(fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL), 'Requires the configured PostgreSQL test database.');

it('persists one delivery and queues one encrypted job for a duplicate business event', function () {
    Queue::fake();
    $user = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $dispatcher = app(TransactionalMailDispatcher::class);
    $payload = ['order_public_id' => '01ORDERDEMO', 'status_label' => 'Lunas', 'amount_label' => 'Rp 699.000'];

    $first = $dispatcher->dispatch($user, TransactionalMailType::PaymentReceipt, 'receipt:test:1', $payload);
    $second = $dispatcher->dispatch($user, TransactionalMailType::PaymentReceipt, 'receipt:test:1', $payload);

    expect($first->getKey())->toBe($second->getKey())
        ->and(NotificationDelivery::query()->count())->toBe(1)
        ->and($first->recipient_hash)->toBe(hash('sha256', $user->email));
    Queue::assertPushed(SendTransactionalMail::class, 1);
    Queue::assertPushed(function (SendTransactionalMail $job): bool {
        return ! str_contains(serialize($job), '01ORDERDEMO') && ! str_contains(serialize($job), 'member.complete@career.test');
    });
})->skip(fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL), 'Requires the configured PostgreSQL test database.');

it('sends a queued mail once and records only a safe failure code contract', function () {
    Queue::fake();
    Mail::fake();
    $user = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $delivery = app(TransactionalMailDispatcher::class)->dispatch($user, TransactionalMailType::SubscriptionExpiring, 'subscription-expiring:test:1', ['plan_name' => 'Complete', 'ends_at' => '30 Agu 2026']);
    $job = Queue::pushed(SendTransactionalMail::class)->first();
    expect($job)->toBeInstanceOf(SendTransactionalMail::class);

    $job->handle();
    $job->handle();

    Mail::assertSent(TransactionalMail::class, 1);
    expect($delivery->fresh()->status)->toBe('sent')
        ->and($delivery->fresh()->attempts)->toBe(1)
        ->and($delivery->fresh()->last_error_code)->toBeNull();
})->skip(fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL), 'Requires the configured PostgreSQL test database.');

it('dispatches entitlement-aware live class reminders idempotently without provider secrets', function () {
    Queue::fake();
    $live = LiveClass::query()->where('title', 'Kelas Upcoming')->firstOrFail();
    config()->set('notifications.live_class_reminders_enabled', true);
    config()->set('notifications.live_class_reminder_minutes', [2880]);

    $first = app(DispatchLiveClassReminders::class)->execute();
    $second = app(DispatchLiveClassReminders::class)->execute();

    expect($first)->toBeGreaterThanOrEqual(1)
        ->and($second)->toBe(0)
        ->and(NotificationDelivery::query()->where('event_type', TransactionalMailType::LiveClassReminder)->count())->toBe($first);
    Queue::assertPushed(SendTransactionalMail::class, function (SendTransactionalMail $job): bool {
        return ! str_contains(serialize($job), 'zoom.example.test') && str_contains($job->deliveryPublicId, '');
    });
})->skip(fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL), 'Requires the configured PostgreSQL and Redis test infrastructure.');
