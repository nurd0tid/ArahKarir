<?php

namespace App\Enums;

enum MemberStageProgressStatus: string
{
    case Current = 'current';
    case Completed = 'completed';
}
