<?php

namespace App\Enums;

enum SeasonStatus: string
{
    case Draft = 'draft';
    case Upcoming = 'upcoming';
    case Active = 'active';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Upcoming => 'Akan datang',
            self::Active => 'Aktif',
            self::Archived => 'Historis',
        };
    }
}
