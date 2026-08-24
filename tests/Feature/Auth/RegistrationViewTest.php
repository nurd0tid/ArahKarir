<?php

use App\Jobs\SendEmailVerificationOtp;
use App\Mail\EmailVerificationOtpMail;
use Illuminate\Support\Facades\Crypt;

it('renders a noindex SSR registration form with versioned legal consent', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('Buat akun ArahKarier')
        ->assertSee('name="terms_document_id" value="01K3M9T7QK0000000000000001"', false)
        ->assertSee('name="privacy_document_id" value="01K3M9T7QK0000000000000002"', false)
        ->assertSee('terms-v1.0')
        ->assertSee('privacy-v1.0')
        ->assertSee('data-loading-form', false)
        ->assertSee('<meta name="robots" content="noindex,nofollow">', false);
});

it('keeps the OTP screen protected and renders accessible input states', function () {
    $this->get('/email/otp')->assertRedirect('/login');

    $this->view('auth.verify-email-otp', [
        'challengeId' => '01K3M9T7QK0000000000000099',
        'maskedEmail' => 'me•••@example.test',
    ])
        ->assertSee('Verifikasi email')
        ->assertSee('autocomplete="one-time-code"', false)
        ->assertSee('inputmode="numeric"', false)
        ->assertSee('pattern="[0-9]{6}"', false)
        ->assertSee('Maksimal 5 percobaan');
});

it('exposes auth state previews only in local and testing environments', function () {
    $this->get('/ui/auth/register-loading')->assertOk()->assertSee('aria-busy="true"', false)->assertSee('Memproses…');
    $this->get('/ui/auth/register-error')->assertOk()->assertSee('Periksa kembali data berikut:')->assertSee('Masukkan alamat email yang valid.');
    $this->get('/ui/auth/otp')->assertOk()->assertSee('me••••@example.test');
    $this->get('/ui/auth/verified')->assertOk()->assertSee('Email berhasil diverifikasi');
});

it('never places a plaintext OTP in the serialized queue job payload', function () {
    $otp = '730194';
    $job = new SendEmailVerificationOtp(
        '01K3M9T7QK0000000000000011',
        '01K3M9T7QK0000000000000012',
        Crypt::encryptString($otp),
        now()->addMinutes(10)->toIso8601String(),
    );

    expect(serialize($job))
        ->not->toContain($otp)
        ->and($job->queue)->toBe('critical-mail')
        ->and($job->uniqueId())->toBe('01K3M9T7QK0000000000000012');
});

it('renders the OTP mail without exposing unrelated account secrets', function () {
    $mail = new EmailVerificationOtpMail(
        recipientName: 'Member Uji',
        otp: '481205',
        expiresAt: now()->addMinutes(10)->toIso8601String(),
    );

    $html = $mail->render();

    expect($html)
        ->toContain('481205')
        ->toContain('Jangan membagikan kode')
        ->not->toContain('password')
        ->not->toContain('session');
});
