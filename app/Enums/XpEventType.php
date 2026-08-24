<?php

namespace App\Enums;

enum XpEventType: string
{
    case ProfileCompleted = 'profile_completed';
    case ExamCompleted = 'exam_completed';
    case BoosterCompleted = 'booster_completed';
    case MaterialCompleted = 'material_completed';
    case LiveClassAttended = 'live_class_attended';
    case StreakAchieved = 'streak_achieved';
    case ManualAdjustment = 'manual_adjustment';
}
