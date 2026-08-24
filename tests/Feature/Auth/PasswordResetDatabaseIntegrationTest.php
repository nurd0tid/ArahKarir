<?php

use App\Enums\TransactionalMailType;
use App\Models\NotificationDelivery;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;

function passwordResetDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (passwordResetDatabaseTestsEnabled()) {
        Queue::fake();
        $this->artisan('migrate:fresh')->assertExitCode(0);
    }
});

it('returns the same generic reset-link response for known and unknown email addresses', function () {
    $user = User::factory()->create(['email' => 'reset.member@career.test']);

    foreach ([$user->email, 'unknown.member@career.test'] as $email) {
        $this->post(route('password.email'), ['email' => $email])
            ->assertRedirect()
            ->assertSessionHas('status', 'Permintaan diterima. Periksa email kamu bila akun tersebut terdaftar.')
            ->assertSessionHasNoErrors();
    }

    expect(NotificationDelivery::query()->where('event_type', TransactionalMailType::PasswordReset->value)->count())->toBe(1);
})->skip(fn (): bool => ! passwordResetDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('resets the password with a valid token and revokes existing sessions', function () {
    $user = User::factory()->create(['email' => 'reset.session@career.test', 'password' => 'OldPassword#123']);
    $session = $user->userSessions()->create([
        'session_fingerprint_hash' => hash('sha256', 'reset-session'),
        'device_label' => 'Chrome · Windows',
        'user_agent_hash' => hash('sha256', 'browser'),
        'last_ip_hash' => hash('sha256', '127.0.0.1'),
        'first_seen_at' => now()->subHour(),
        'last_seen_at' => now(),
    ]);
    $oldRememberToken = $user->remember_token;
    $token = Password::broker()->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewPassword#456',
        'password_confirmation' => 'NewPassword#456',
    ])->assertRedirect(route('login'));

    expect(Hash::check('NewPassword#456', $user->refresh()->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe($oldRememberToken)
        ->and($session->refresh()->revoked_reason)->toBe('security_policy')
        ->and($session->revoked_at)->not->toBeNull()
        ->and(NotificationDelivery::query()->where('event_type', TransactionalMailType::PasswordChanged->value)->exists())->toBeTrue();
})->skip(fn (): bool => ! passwordResetDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('rejects an invalid reset token without changing the password', function () {
    $user = User::factory()->create(['email' => 'reset.invalid@career.test', 'password' => 'OriginalPassword#123']);

    $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'NewPassword#456',
        'password_confirmation' => 'NewPassword#456',
    ])->assertSessionHasErrors('email');

    expect(Hash::check('OriginalPassword#123', $user->refresh()->password))->toBeTrue();
})->skip(fn (): bool => ! passwordResetDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
