<?php

namespace App\Enums;

enum KnowUsFrom: string
{
    case SearchEngine = 'search_engine';
    case SocialMedia = 'social_media';
    case Friend = 'friend';
    case Campus = 'campus';
    case Community = 'community';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::SearchEngine => 'Mesin pencari',
            self::SocialMedia => 'Media sosial',
            self::Friend => 'Teman atau keluarga',
            self::Campus => 'Kampus',
            self::Community => 'Komunitas',
            self::Other => 'Lainnya',
        };
    }
}
