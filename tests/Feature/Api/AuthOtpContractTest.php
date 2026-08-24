<?php

it('returns the canonical validation envelope for an invalid API registration', function () {
    $response = $this->postJson('/api/v1/auth/register', []);

    $response
        ->assertUnprocessable()
        ->assertHeader('X-Request-ID')
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'VALIDATION_FAILED')
        ->assertJsonPath('data', null)
        ->assertJsonStructure(['errors' => ['name', 'email', 'password', 'terms_document_id', 'privacy_document_id', 'terms_accepted', 'privacy_accepted'], 'meta' => ['request_id', 'timestamp']]);
});

it('rejects invalid temporary verification contexts without querying an account', function () {
    $this->postJson('/api/v1/auth/email/otp/send', ['verification_token' => 'invalid-token'])
        ->assertUnauthorized()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'AUTH_VERIFICATION_CONTEXT_INVALID');

    $this->postJson('/api/v1/auth/email/otp/verify', [
        'verification_token' => 'invalid-token',
        'challenge_id' => '01K3M9T7QK0000000000000099',
        'otp' => '123456',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'AUTH_VERIFICATION_CONTEXT_INVALID');
});

it('rate limits malformed OTP API traffic with a machine-readable response', function () {
    foreach (range(1, 6) as $_) {
        $this->postJson('/api/v1/auth/email/otp/send', ['verification_token' => 'invalid-token']);
    }

    $this->postJson('/api/v1/auth/email/otp/send', ['verification_token' => 'invalid-token'])
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'RATE_LIMITED');
});
