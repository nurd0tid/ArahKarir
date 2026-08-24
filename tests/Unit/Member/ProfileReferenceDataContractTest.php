<?php

it('ships the canonical 2025 Indonesian province and city reference dataset', function () {
    $provincePath = database_path('data/indonesia_provinces_2025.json');
    $cityPath = database_path('data/indonesia_cities_2025.json');
    $provinces = json_decode((string) file_get_contents($provincePath), true, flags: JSON_THROW_ON_ERROR);
    $cities = json_decode((string) file_get_contents($cityPath), true, flags: JSON_THROW_ON_ERROR);

    expect($provinces)->toHaveCount(38)
        ->and($cities)->toHaveCount(514)
        ->and(collect($cities)->pluck('kode_provinsi')->unique())->toHaveCount(38)
        ->and(hash_file('sha256', $provincePath))->toBe('03ff70184bfd38e4d83ba6a25d7ec9be96ddfdbf3431e4aa82ea528abc2812e3')
        ->and(hash_file('sha256', $cityPath))->toBe('4ec58f9a9ed55e3db63b0460f099c60871b79f3e42171cb92e2af95c70420adc');
});

it('keeps profile media source of truth to Cloudinary identity metadata', function () {
    $migration = (string) file_get_contents(database_path('migrations/2026_08_23_203000_create_member_profile_reference_tables.php'));

    expect($migration)
        ->toContain("Schema::create('media_assets'")
        ->toContain('cloudinary_public_id')
        ->toContain('avatar_media_asset_id')
        ->not->toContain('secure_url')
        ->not->toContain('temporary_url');
});
