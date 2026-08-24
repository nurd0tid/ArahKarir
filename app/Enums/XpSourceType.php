<?php

namespace App\Enums;

enum XpSourceType: string
{
    case Profile = 'profile';
    case ExamAttempt = 'exam_attempt';
    case Material = 'material';
    case LiveClass = 'live_class';
    case Streak = 'streak';
    case Manual = 'manual';
}
