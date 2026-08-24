<?php

namespace App\Enums;

enum ExamReviewVisibility: string
{
    case Never = 'never';
    case AfterExam = 'after_exam';
    case AfterWindow = 'after_window';
}
