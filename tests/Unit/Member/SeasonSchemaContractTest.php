<?php

it('keeps active season as a unique user preference rather than profile entitlement state', function () {
    $profileMigration = (string) file_get_contents(database_path('migrations/2026_08_23_203000_create_member_profile_reference_tables.php'));
    $preferenceMigration = (string) file_get_contents(database_path('migrations/2026_08_23_204000_create_user_season_preferences.php'));

    expect($profileMigration)
        ->not->toContain("foreignId('active_season_id')")
        ->toContain('required_entitlement_code')
        ->toContain('seasons_single_default')
        ->and($preferenceMigration)
        ->toContain("Schema::create('user_season_preferences'")
        ->toContain("foreignId('user_id')->unique()")
        ->toContain("foreignId('season_id')");
});
