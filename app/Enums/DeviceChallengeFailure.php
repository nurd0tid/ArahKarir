<?php

namespace App\Enums;

enum DeviceChallengeFailure: string
{
    case Invalid = 'invalid';
    case Expired = 'expired';
    case Consumed = 'consumed';
    case AccountUnavailable = 'account_unavailable';
}
