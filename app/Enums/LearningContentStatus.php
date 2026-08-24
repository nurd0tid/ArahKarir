<?php

namespace App\Enums;

enum LearningContentStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
