<?php

use App\Enums\RoleName;
use App\Enums\SecurityEventType;
use App\Models\LoginChallenge;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Models\UserSession;
use App\Services\Auth\LoginChallengeService;
use Database\Seeders\RbacSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

function loginSecurityDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (loginSecurityDatabaseTestsEnabled()) {
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(RbacSeeder::class);
        config()->set('auth_sessions.max_active_devices', 1);
    }
});

function loginSecurityUser(array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'email' => 'login.member@example.test',
        'password' => Hash::make('AmanSekali#123'),
        'account_status' => 'active',
    ], $overrides));
    $user->assignRole(RoleName::Member->value);

    return $user;
}

it('rotates and records a successful login session with a security event', function () {
    $user = loginSecurityUser();

    $this->postJson('/login', [
        'email' => $user->email,
        'password' => 'AmanSekali#123',
    ])->assertOk()->assertJsonPath('code', 'AUTH_LOGIN_SUCCESS');

    expect(UserSession::query()->whereBelongsTo($user)->whereNull('revoked_at')->count())->toBe(1)
        ->and(SecurityEvent::query()->whereBelongsTo($user)->where('event', SecurityEventType::LoginSucceeded)->exists())->toBeTrue()
        ->and(session('auth_session_public_id'))->not->toBeNull();
})->skip(fn (): bool => ! loginSecurityDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('returns generic invalid credentials and records only hashed security metadata', function () {
    $user = loginSecurityUser();

    $this->postJson('/login', ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'AUTH_INVALID_CREDENTIALS')
        ->assertJsonMissing(['password' => 'wrong-password']);

    $event = SecurityEvent::query()->where('event', SecurityEventType::LoginFailed)->sole();
    expect($event->identifier_hash)->toHaveLength(64)
        ->and($event->metadata)->toBeNull()
        ->and(json_encode($event->getAttributes()))->not->toContain($user->email, 'wrong-password');
})->skip(fn (): bool => ! loginSecurityDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('denies suspended accounts with the same generic error', function () {
    $user = loginSecurityUser(['account_status' => 'suspended']);

    $this->postJson('/login', ['email' => $user->email, 'password' => 'AmanSekali#123'])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'AUTH_INVALID_CREDENTIALS');

    $this->assertGuest();
})->skip(fn (): bool => ! loginSecurityDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('routes an unverified account to OTP after a successful login', function () {
    $user = loginSecurityUser(['email_verified_at' => null]);

    $this->post('/login', ['email' => $user->email, 'password' => 'AmanSekali#123'])
        ->assertRedirect(route('verification.otp.show'));
})->skip(fn (): bool => ! loginSecurityDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('throttles the sixth invalid login attempt per email and ip', function () {
    $user = loginSecurityUser();

    foreach (range(1, 5) as $_) {
        $this->postJson('/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
    }

    $this->postJson('/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertTooManyRequests()
        ->assertJsonPath('code', 'AUTH_RATE_LIMITED');
})->skip(fn (): bool => ! loginSecurityDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('requires explicit takeover then atomically revokes the old session and consumes the challenge once', function () {
    $user = loginSecurityUser();
    $user->userSessions()->create([
        'session_fingerprint_hash' => hash('sha256', 'old'),
        'device_label' => 'Firefox · Linux',
        'first_seen_at' => now(),
        'last_seen_at' => now(),
    ]);

    $this->post('/login', ['email' => $user->email, 'password' => 'AmanSekali#123'])
        ->assertRedirect(route('login.device.show'));
    $this->assertGuest();
    $this->get(route('login.device.show'))->assertOk()->assertSee('Firefox · Linux');

    $this->post(route('login.device.takeover'))->assertRedirect('/member');
    $this->assertAuthenticatedAs($user);

    expect(UserSession::query()->whereBelongsTo($user)->where('revoked_reason', 'takeover')->count())->toBe(1)
        ->and(UserSession::query()->whereBelongsTo($user)->whereNull('revoked_at')->count())->toBe(1)
        ->and(LoginChallenge::query()->whereNotNull('consumed_at')->count())->toBe(1)
        ->and(SecurityEvent::query()->whereBelongsTo($user)->where('event', SecurityEventType::SessionTakeover)->exists())->toBeTrue();

    Auth::guard('web')->logout();
    $this->post(route('login.device.takeover'))->assertRedirect('/login');
})->skip(fn (): bool => ! loginSecurityDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('cancels a challenge without revoking the existing session', function () {
    $user = loginSecurityUser();
    $user->userSessions()->create([
        'session_fingerprint_hash' => hash('sha256', 'existing'),
        'device_label' => 'Chrome · Windows',
        'first_seen_at' => now(),
        'last_seen_at' => now(),
    ]);

    $this->post('/login', ['email' => $user->email, 'password' => 'AmanSekali#123']);
    $this->post(route('login.device.cancel'))->assertRedirect('/login');

    expect(UserSession::query()->whereBelongsTo($user)->whereNull('revoked_at')->count())->toBe(1)
        ->and(LoginChallenge::query()->whereNotNull('cancelled_at')->count())->toBe(1);
})->skip(fn (): bool => ! loginSecurityDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('rejects an expired takeover challenge without authenticating the user', function () {
    $user = loginSecurityUser();
    $request = Request::create('/login', 'POST', server: ['HTTP_USER_AGENT' => 'Chrome on test']);
    $token = app(LoginChallengeService::class)->issue($user, $request, false);
    LoginChallenge::query()->update(['expires_at' => now()->subSecond()]);

    $this->withSession(['device_login_challenge' => $token])
        ->post(route('login.device.takeover'))
        ->assertRedirect('/login');

    $this->assertGuest();
    expect(LoginChallenge::query()->whereNotNull('cancelled_at')->count())->toBe(1);
})->skip(fn (): bool => ! loginSecurityDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('forces an already-issued revoked session through the safe re-login path', function () {
    $user = loginSecurityUser();
    $tracked = $user->userSessions()->create([
        'session_fingerprint_hash' => hash('sha256', 'revoked'),
        'device_label' => 'Safari · iOS',
        'first_seen_at' => now(),
        'last_seen_at' => now(),
        'revoked_at' => now(),
        'revoked_reason' => 'takeover',
    ]);

    $this->actingAs($user)->withSession(['auth_session_public_id' => $tracked->public_id])
        ->get(route('verification.otp.show'))
        ->assertRedirect('/login');
    $this->assertGuest();
})->skip(fn (): bool => ! loginSecurityDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
