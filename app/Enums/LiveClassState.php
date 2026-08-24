<?php

namespace App\Enums;

enum LiveClassState: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Upcoming = 'upcoming';
    case Live = 'live';
    case Ended = 'ended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft', self::Scheduled => 'Terjadwal', self::Upcoming => 'Upcoming',
            self::Live => 'Live', self::Ended => 'Berakhir', self::Cancelled => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Live => 'success', self::Upcoming => 'info', self::Cancelled => 'danger',
            self::Ended => 'neutral', self::Scheduled => 'warning', self::Draft => 'neutral',
        };
    }
}
