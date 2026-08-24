<?php

namespace App\Enums;

enum RankingAttemptPolicy: string
{
    case FirstValid = 'first_valid';
    case BestValid = 'best_valid';
    case LatestValid = 'latest_valid';
    case None = 'none';
}
