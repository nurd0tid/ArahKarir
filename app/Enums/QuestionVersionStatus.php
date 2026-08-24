<?php

namespace App\Enums;

enum QuestionVersionStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
