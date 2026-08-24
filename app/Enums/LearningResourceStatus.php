<?php

namespace App\Enums;

enum LearningResourceStatus: string
{
    case Draft = 'draft';
    case Upcoming = 'upcoming';
    case Published = 'published';
    case Archived = 'archived';
}
