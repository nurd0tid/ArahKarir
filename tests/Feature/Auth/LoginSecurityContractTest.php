<?php

it('renders a generic noindex login form with loading and remember states', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex,nofollow">', false)
        ->assertSee('data-loading-form', false)
        ->assertSee('data-auth-login-form', false)
        ->assertSee('data-auth-login-error', false)
        ->assertSee('name="remember"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('Lupa password?')
        ->assertSee('href="'.route('password.request').'"', false);

    $this->get('/ui/auth/login-loading')
        ->assertOk()
        ->assertSee('aria-busy="true"', false)
        ->assertSee('Memeriksa…');

    $this->get('/ui/auth/login-error')
        ->assertOk()
        ->assertSee('Email atau password tidak sesuai, atau akun belum dapat digunakan.')
        ->assertDontSee('data-validation-summary', false)
        ->assertDontSee('tabindex="-1"', false);
});
it('uses an explicit login redirect and restores the loading state after browser history navigation', function () {
    $script = file_get_contents(resource_path('js/app.js'));

    expect($script)
        ->toContain('form[data-auth-login-form]')
        ->toContain('window.location.replace(redirectUrl)')
        ->toContain("window.addEventListener('pageshow'")
        ->toContain('resetLoadingForm(form)');
});

it('renders an accessible mobile-friendly device conflict without sensitive session details', function () {
    $response = $this->get('/ui/auth/device-conflict');

    $response
        ->assertOk()
        ->assertSee('<dialog open', false)
        ->assertSee('aria-labelledby="device-dialog-title"', false)
        ->assertSee('Chrome · Windows')
        ->assertSee('Gunakan Perangkat Ini')
        ->assertSee('Batalkan Login')
        ->assertDontSee('session_fingerprint_hash')
        ->assertDontSee('user_agent_hash')
        ->assertDontSee('ip_hash')
        ->assertDontSee('127.0.0.1');
});

it('protects real device challenge pages behind a one-time server session value', function () {
    $this->get('/login/device')
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');
});

it('keeps session tracking and challenge secrets separate from raw framework session ids', function () {
    $migration = file_get_contents(database_path('migrations/2026_08_23_202000_create_session_security_tables.php'));
    $service = file_get_contents(app_path('Services/Auth/LoginChallengeService.php'));
    $pipeline = file_get_contents(app_path('Providers/FortifyServiceProvider.php'));

    expect($migration)
        ->toContain("Schema::create('user_sessions'")
        ->toContain('$'."table->char('session_fingerprint_hash', 64)->unique()")
        ->toContain('$'."table->char('secret_digest', 64)")
        ->not->toContain('$'."table->string('session_id'")
        ->and($service)
        ->toContain('random_bytes(32)')
        ->toContain('hash_equals')
        ->not->toContain("'password'")
        ->and($pipeline)
        ->toContain('DetectActiveDeviceConflict::class')
        ->toContain('PrepareAuthenticatedSession::class')
        ->toContain('RecordAuthenticatedSession::class');
});
