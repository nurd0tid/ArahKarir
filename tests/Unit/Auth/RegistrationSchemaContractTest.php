<?php

it('defines durable legal consent and OTP audit metadata without plaintext secret columns', function () {
    $path = dirname(__DIR__, 3).'/database/migrations/2026_08_23_201000_create_registration_and_email_otp_tables.php';
    $migration = file_get_contents($path);

    expect($migration)
        ->toContain("Schema::create('member_profiles'")
        ->toContain("Schema::create('legal_documents'")
        ->toContain("Schema::create('legal_consents'")
        ->toContain("Schema::create('email_verification_events'")
        ->toContain("\$table->unique(['user_id', 'legal_document_id'])")
        ->toContain('email_verification_events_status_check')
        ->not->toContain("\$table->string('otp'")
        ->not->toContain("\$table->string('digest'");
});
