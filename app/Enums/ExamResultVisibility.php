<?php

namespace App\Enums;

enum ExamResultVisibility: string
{
    case AfterSubtest = 'after_subtest';
    case AfterExam = 'after_exam';
    case AfterWindow = 'after_window';
}
