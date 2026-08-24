<?php

it('renders the responsive member profile with every required onboarding field', function () {
    $this->get('/ui/member/profile')
        ->assertOk()
        ->assertSee('Lengkapi profilmu')
        ->assertSee('name="username"', false)
        ->assertSee('name="phone_whatsapp"', false)
        ->assertSee('name="province_id"', false)
        ->assertSee('name="city_id"', false)
        ->assertSee('name="university_choice"', false)
        ->assertSee('name="major_choice"', false)
        ->assertSee('name="graduation_year"', false)
        ->assertSee('name="know_us_from"', false)
        ->assertSee('name="active_season_id"', false)
        ->assertSee('value="preset_female"', false)
        ->assertSee('value="preset_male"', false)
        ->assertSee('value="photo"', false)
        ->assertSee('name="robots" content="noindex,nofollow"', false)
        ->assertSee('x-data="profileForm(', false);
});

it('renders deterministic loading and validation error states', function () {
    $this->get('/ui/member/profile-loading')
        ->assertOk()
        ->assertSee('aria-busy="true"', false);

    $this->get('/ui/member/profile-error')
        ->assertOk()
        ->assertSee('Periksa kembali data berikut')
        ->assertSee('Gunakan nomor WhatsApp valid')
        ->assertSee('Kota/kabupaten tidak sesuai')
        ->assertSee('tabindex="-1"', false);
});

it('returns the dependent city preview through the shared API contract', function () {
    $response = $this->withHeader('X-Request-ID', '01K3M9T7QK0000000000000999')
        ->getJson('/ui/member/profile/reference/provinces/01K3M9T7QK0000000000000302/cities');

    $response->assertOk()
        ->assertHeader('X-Request-ID', '01K3M9T7QK0000000000000999')
        ->assertJsonPath('success', true)
        ->assertJsonPath('code', 'PROFILE_CITIES_LISTED')
        ->assertJsonCount(2, 'data.items')
        ->assertJsonPath('errors', null)
        ->assertJsonPath('meta.request_id', '01K3M9T7QK0000000000000999');
});

it('keeps the dashboard discoverable and shows a visible server-gate recovery action', function () {
    $this->get('/ui/member/onboarding')
        ->assertOk()
        ->assertSee('Lengkapi data diri untuk mulai belajar')
        ->assertSee('Tahap 1')
        ->assertSee('Tahap 2')
        ->assertSee('Tahap 3')
        ->assertSee('Lengkapi profil untuk membuka tindakan ini.')
        ->assertSee(route('member.profile.show'));
});
