<?php

use App\Enums\EmailVerificationEventStatus;
use App\Jobs\SendEmailVerificationOtp;
use App\Models\EmailVerificationEvent;
use App\Models\User;
use Database\Seeders\AuthDemoSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Queue;

function registrationDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (registrationDatabaseTestsEnabled()) {
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(RbacSeeder::class);
    }
});

function validRegistrationPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Member Baru',
        'email' => 'member.baru@example.test',
        'password' => 'AmanSekali#123',
        'password_confirmation' => 'AmanSekali#123',
        'terms_document_id' => '01K3M9T7QK0000000000000001',
        'privacy_document_id' => '01K3M9T7QK0000000000000002',
        'terms_accepted' => '1',
        'privacy_accepted' => '1',
    ], $overrides);
}

it('registers user profile and two legal consents transactionally then queues OTP', function () {
    Queue::fake();

    $this->post('/register', validRegistrationPayload())
        ->assertRedirect(route('verification.otp.show'))
        ->assertSessionHas('success');

    $user = User::query()->where('email', 'member.baru@example.test')->firstOrFail();

    $this->assertAuthenticatedAs($user);

    expect($user->memberProfile()->exists())->toBeTrue()
        ->and($user->legalConsents()->count())->toBe(2)
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->public_id)->not->toBeEmpty();

    Queue::assertPushed(SendEmailVerificationOtp::class, function (SendEmailVerificationOtp $job): bool {
        return ! str_contains(serialize($job), Crypt::decryptString($job->encryptedOtp));
    });
})->skip(fn (): bool => ! registrationDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('rejects weak credentials and missing legal consent without partial user creation', function () {
    Queue::fake();

    $this->post('/register', validRegistrationPayload([
        'email' => 'invalid@example.test',
        'password' => 'weak',
        'password_confirmation' => 'weak',
        'privacy_accepted' => null,
    ]))->assertSessionHasErrors(['password', 'privacy_accepted']);

    expect(User::query()->where('email', 'invalid@example.test')->exists())->toBeFalse();
    Queue::assertNothingPushed();
})->skip(fn (): bool => ! registrationDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('verifies the current OTP and invalidates it after one successful use', function () {
    Queue::fake();
    $this->post('/register', validRegistrationPayload());

    $job = null;
    Queue::assertPushed(SendEmailVerificationOtp::class, function (SendEmailVerificationOtp $queued) use (&$job): bool {
        $job = $queued;

        return true;
    });

    expect($job)->toBeInstanceOf(SendEmailVerificationOtp::class);
    $otp = Crypt::decryptString($job->encryptedOtp);

    $this->post(route('verification.otp.verify'), [
        'challenge_id' => $job->challengeId,
        'otp' => $otp,
    ])->assertRedirect(route('verification.otp.success'));

    $user = User::query()->where('email', 'member.baru@example.test')->firstOrFail();
    $event = EmailVerificationEvent::query()->where('public_id', $job->challengeId)->firstOrFail();

    expect($user->email_verified_at)->not->toBeNull()
        ->and($event->status)->toBe(EmailVerificationEventStatus::Verified);
})->skip(fn (): bool => ! registrationDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('locks a challenge after five invalid OTP attempts', function () {
    Queue::fake();
    $this->post('/register', validRegistrationPayload());
    $job = null;
    Queue::assertPushed(SendEmailVerificationOtp::class, function (SendEmailVerificationOtp $queued) use (&$job): bool {
        $job = $queued;

        return true;
    });

    foreach (range(1, 4) as $_) {
        $this->post(route('verification.otp.verify'), ['challenge_id' => $job->challengeId, 'otp' => '000000'])
            ->assertSessionHasErrors('otp');
    }

    $this->post(route('verification.otp.verify'), ['challenge_id' => $job->challengeId, 'otp' => '000000'])
        ->assertSessionHasErrors(['otp' => 'Batas percobaan kode tercapai. Minta kode baru.']);

    $event = EmailVerificationEvent::query()->where('public_id', $job->challengeId)->firstOrFail();
    expect($event->failed_attempts)->toBe(5)
        ->and($event->status)->toBe(EmailVerificationEventStatus::AttemptsExceeded);
})->skip(fn (): bool => ! registrationDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('enforces resend cooldown and invalidates the previous challenge', function () {
    Queue::fake();
    $this->post('/register', validRegistrationPayload());
    $firstChallenge = EmailVerificationEvent::query()->sole()->public_id;

    $this->post(route('verification.otp.resend'))->assertSessionHasErrors('resend');

    $this->travel(61)->seconds();
    $this->post(route('verification.otp.resend'))->assertSessionHas('success');

    expect(EmailVerificationEvent::query()->count())->toBe(2)
        ->and(EmailVerificationEvent::query()->where('public_id', $firstChallenge)->value('status'))->toBe(EmailVerificationEventStatus::Invalidated);
})->skip(fn (): bool => ! registrationDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('seeds the unverified demo persona idempotently and routes login to OTP', function () {
    config()->set('demo.seed_enabled', true);
    config()->set('demo.password', 'DemoAman#123');

    $this->seed(AuthDemoSeeder::class);
    $this->seed(AuthDemoSeeder::class);

    expect(User::query()->where('email', 'member.unverified@career.test')->count())->toBe(1);

    $user = User::query()->where('email', 'member.unverified@career.test')->firstOrFail();
    expect($user->email_verified_at)->toBeNull()
        ->and($user->memberProfile()->exists())->toBeTrue()
        ->and($user->legalConsents()->count())->toBe(2);

    $deviceUser = User::query()->where('email', 'member.device@career.test')->firstOrFail();
    expect($deviceUser->userSessions()->whereNull('revoked_at')->count())->toBe(1)
        ->and($deviceUser->email_verified_at)->not->toBeNull();

    $this->post('/login', [
        'email' => 'member.unverified@career.test',
        'password' => 'DemoAman#123',
    ])->assertRedirect(route('verification.otp.show'));
})->skip(fn (): bool => ! registrationDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('completes the canonical API registration and OTP verification contract', function () {
    Queue::fake();

    $registration = $this->postJson('/api/v1/auth/register', validRegistrationPayload([
        'email' => 'api.member@example.test',
    ]));

    $registration
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('code', 'AUTH_REGISTERED_VERIFICATION_REQUIRED')
        ->assertJsonPath('data.delivery_queued', true)
        ->assertJsonStructure(['data' => ['user_id', 'verification_token', 'challenge_id'], 'meta' => ['request_id', 'timestamp']]);

    $job = null;
    Queue::assertPushed(SendEmailVerificationOtp::class, function (SendEmailVerificationOtp $queued) use (&$job): bool {
        $job = $queued;

        return true;
    });

    $this->postJson('/api/v1/auth/email/otp/verify', [
        'verification_token' => $registration->json('data.verification_token'),
        'challenge_id' => $registration->json('data.challenge_id'),
        'otp' => Crypt::decryptString($job->encryptedOtp),
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('code', 'AUTH_EMAIL_VERIFIED');
})->skip(fn (): bool => ! registrationDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
