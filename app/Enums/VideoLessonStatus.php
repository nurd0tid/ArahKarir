<?php

namespace App\Enums;

enum VideoLessonStatus: string
{
    case Processing = 'processing';
    case Published = 'published';
    case Failed = 'failed';
    case Archived = 'archived';
}
