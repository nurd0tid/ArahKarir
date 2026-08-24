<?php

namespace App\Enums;

enum ExamAttemptSubtestStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Submitted = 'submitted';
    case AutoSubmitted = 'auto_submitted';
}
