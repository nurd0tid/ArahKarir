<?php

namespace App\Enums;

enum EntitlementGrantStatus: string
{
    case Active = 'active';
    case Revoked = 'revoked';
    case Expired = 'expired';
}
