<?php

namespace App\Enums;

enum StageStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Archived = 'archived';
}
