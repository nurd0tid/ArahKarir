<?php

use App\Enums\TransactionalMailType;
use App\Mail\TransactionalMail;

test('all transactional mail types render a safe branded template', function (TransactionalMailType $type, array $payload) {
    $html = (new TransactionalMail($type, 'Member Demo', $payload))->render();

    expect($html)->toContain('ArahKarier')
        ->not->toContain('zoom.example.test')
        ->not->toContain('api_secret')
        ->not->toContain('Authorization:');
})->with([
    'password reset' => [TransactionalMailType::PasswordReset, ['action_url' => 'https://career.test/reset/signed', 'expires_minutes' => 60]],
    'password changed' => [TransactionalMailType::PasswordChanged, ['changed_at' => '24 Agu 2026 10.00 WIB']],
    'email changed' => [TransactionalMailType::EmailChanged, ['changed_at' => '24 Agu 2026 10.00 WIB']],
    'payment receipt' => [TransactionalMailType::PaymentReceipt, ['order_public_id' => '01DEMO', 'status_label' => 'Lunas', 'amount_label' => 'Rp 299.000']],
    'payment status' => [TransactionalMailType::PaymentStatus, ['order_public_id' => '01DEMO', 'status_label' => 'Gagal', 'amount_label' => 'Rp 299.000']],
    'subscription activated' => [TransactionalMailType::SubscriptionActivated, ['plan_name' => 'Complete', 'ends_at' => '24 Agu 2027']],
    'subscription expiring' => [TransactionalMailType::SubscriptionExpiring, ['plan_name' => 'Complete', 'ends_at' => '24 Agu 2027']],
    'live class reminder' => [TransactionalMailType::LiveClassReminder, ['class_title' => 'Kelas Demo', 'starts_at' => '24 Agu 2026 19.00 WIB', 'minutes_before' => 60, 'detail_url' => 'https://career.test/member/live-classes/demo']],
]);

test('notification implementation uses encrypted payload durable idempotency and bounded retries', function () {
    $migration = file_get_contents(database_path('migrations/2026_08_24_217000_create_notification_deliveries_table.php'));
    $dispatcher = file_get_contents(app_path('Services/Notifications/TransactionalMailDispatcher.php'));
    $job = file_get_contents(app_path('Jobs/SendTransactionalMail.php'));
    $reminder = file_get_contents(app_path('Actions/Notifications/DispatchLiveClassReminders.php'));

    expect($migration)->toContain("idempotency_key', 180)->unique()")
        ->toContain("recipient_hash', 64")
        ->not->toContain('payload')
        ->and($dispatcher)->toContain('Crypt::encryptString')
        ->toContain('createOrFirst')
        ->and($job)->toContain('public int $tries = 4')
        ->toContain('public array $backoff = [30, 120, 300, 900]')
        ->not->toContain('Log::')
        ->and($reminder)->not->toContain('join_url')
        ->toContain('requiredFeature');
});
