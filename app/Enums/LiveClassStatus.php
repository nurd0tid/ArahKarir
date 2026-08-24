<?php

namespace App\Enums;

enum LiveClassStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Cancelled = 'cancelled';
}
