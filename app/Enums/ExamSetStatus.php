<?php

namespace App\Enums;

enum ExamSetStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
