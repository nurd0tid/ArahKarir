<?php

use App\Enums\SecurityEventType;
use App\Enums\TransactionalMailType;
use App\Models\NotificationDelivery;
use App\Models\SecurityEvent;
use App\Models\User;
use Database\Seeders\AuthDemoSeeder;
use Illuminate\Support\Facades\Queue;

function privilegedLoginDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (privilegedLoginDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        $this->artisan('migrate:fresh')->assertSuccessful();
        $this->seed(AuthDemoSeeder::class);
    }
});

it('renders a privileged-only login without registration or public recovery actions', function () {
    $this->get(route('admin.login'))->assertOk()
        ->assertSee('Masuk Backoffice')
        ->assertSee('name="login_context" value="backoffice"', false)
        ->assertDontSee('Lupa password?')
        ->assertDontSee('Belum punya akun?')
        ->assertDontSee('href="'.route('register').'"', false);
});

it('accepts operational roles but rejects member and mentor identities on the privileged login', function () {
    $password = 'DemoAmanSekali#123';
    foreach (['member.unverified@career.test', 'mentor@career.test'] as $email) {
        $this->post(route('login.store'), ['email' => $email, 'password' => $password, 'login_context' => 'backoffice']);
        $this->assertGuest();
    }

    $this->post(route('login.store'), ['email' => 'admin@career.test', 'password' => $password, 'login_context' => 'backoffice'])
        ->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs(User::query()->where('email', 'admin@career.test')->firstOrFail());
})->skip(fn (): bool => ! privilegedLoginDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
it('returns deterministic JSON destinations for member mentor and admin login transitions', function () {
    foreach ([
        ['member.incomplete@career.test', [], route('member.dashboard')],
        ['mentor@career.test', [], route('mentor.dashboard')],
        ['admin@career.test', ['login_context' => 'backoffice'], route('admin.dashboard')],
    ] as [$email, $extra, $destination]) {
        $this->postJson(route('login.store'), array_merge([
            'email' => $email,
            'password' => 'DemoAmanSekali#123',
        ], $extra))->assertOk()
            ->assertJsonPath('code', 'AUTH_LOGIN_SUCCESS')
            ->assertJsonPath('data.redirect_url', $destination);

        $this->post(route('logout'))->assertRedirect();
    }
})->skip(fn (): bool => ! privilegedLoginDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('allows dashboard-only audited reset requests for privileged targets and rejects member targets', function () {
    Queue::fake();
    $admin = User::query()->where('email', 'admin@career.test')->firstOrFail();
    $staff = User::query()->where('email', 'staff@career.test')->firstOrFail();
    $member = User::query()->where('email', 'member.unverified@career.test')->firstOrFail();

    $this->actingAs($admin)->post(route('admin.access.users.password-reset', $staff), [
        'current_password' => 'DemoAmanSekali#123',
        'reason' => 'Permintaan pemilik akun melalui tiket internal.',
    ])->assertRedirect()->assertSessionHas('toast_type', 'success');

    expect(SecurityEvent::query()->where('event', SecurityEventType::PrivilegedPasswordResetRequested)->where('user_id', $admin->getKey())->exists())->toBeTrue();
    $this->actingAs($admin)->post(route('admin.access.users.password-reset', $member), [
        'current_password' => 'DemoAmanSekali#123',
        'reason' => 'Permintaan tidak semestinya untuk member.',
    ])->assertForbidden();
})->skip(fn (): bool => ! privilegedLoginDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('silently blocks privileged accounts from the public forgot-password endpoint while mentor remains eligible', function () {
    Queue::fake();

    $this->post(route('password.email'), ['email' => 'admin@career.test'])
        ->assertRedirect()
        ->assertSessionHas('status', 'Permintaan diterima. Periksa email kamu bila akun tersebut terdaftar.');
    expect(NotificationDelivery::query()->where('event_type', TransactionalMailType::PasswordReset)->count())->toBe(0);

    $this->post(route('password.email'), ['email' => 'mentor@career.test'])
        ->assertRedirect()
        ->assertSessionHas('status', 'Permintaan diterima. Periksa email kamu bila akun tersebut terdaftar.');
    expect(NotificationDelivery::query()->where('event_type', TransactionalMailType::PasswordReset)->count())->toBe(1);
})->skip(fn (): bool => ! privilegedLoginDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('rate limits repeated public password reset requests without sending privileged mail', function () {
    Queue::fake();

    foreach (range(1, 3) as $attempt) {
        $this->post(route('password.email'), ['email' => 'admin@career.test'])->assertRedirect();
    }
    $this->post(route('password.email'), ['email' => 'admin@career.test'])->assertTooManyRequests();
    expect(NotificationDelivery::query()->where('event_type', TransactionalMailType::PasswordReset)->count())->toBe(0);
})->skip(fn (): bool => ! privilegedLoginDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
