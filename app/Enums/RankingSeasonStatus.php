<?php

namespace App\Enums;

enum RankingSeasonStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Closed = 'closed';
    case Archived = 'archived';
}
