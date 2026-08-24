<?php

namespace App\Enums;

enum SecurityEventType: string
{
    case LoginFailed = 'login_failed';
    case LoginSucceeded = 'login_succeeded';
    case DeviceConflict = 'device_conflict';
    case SessionTakeover = 'session_takeover';
    case SessionRevoked = 'session_revoked';
    case Logout = 'logout';
    case RoleChanged = 'role_changed';
    case PrivilegedPasswordResetRequested = 'privileged_password_reset_requested';
}
