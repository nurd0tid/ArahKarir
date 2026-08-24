<?php

namespace App\Enums;

enum ExamNavigationMode: string
{
    case Free = 'free';
    case SequentialAnswerRequired = 'sequential_answer_required';
    case SequentialNoBacktrack = 'sequential_no_backtrack';
}
