<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE security_events DROP CONSTRAINT IF EXISTS security_events_event_check');
        DB::statement("ALTER TABLE security_events ADD CONSTRAINT security_events_event_check CHECK (event IN ('login_failed', 'login_succeeded', 'device_conflict', 'session_takeover', 'session_revoked', 'logout', 'role_changed', 'privileged_password_reset_requested'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE security_events DROP CONSTRAINT IF EXISTS security_events_event_check');
        DB::statement("ALTER TABLE security_events ADD CONSTRAINT security_events_event_check CHECK (event IN ('login_failed', 'login_succeeded', 'device_conflict', 'session_takeover', 'session_revoked', 'logout', 'role_changed'))");
    }
};
