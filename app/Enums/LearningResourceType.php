<?php

namespace App\Enums;

enum LearningResourceType: string
{
    case Tryout = 'tryout';
    case Booster = 'booster';
    case LiveClass = 'live_class';
    case Recording = 'recording';
    case Material = 'material';

    public function label(): string
    {
        return match ($this) {
            self::Tryout => 'Tryout',
            self::Booster => 'Booster',
            self::LiveClass => 'Live Class',
            self::Recording => 'Rekaman Live Class',
            self::Material => 'Materi',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Tryout => 'list-checks',
            self::Booster => 'sparkles',
            self::LiveClass => 'calendar-clock',
            self::Recording => 'video',
            self::Material => 'file-text',
        };
    }
}
