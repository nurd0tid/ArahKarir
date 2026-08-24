<?php

namespace App\Enums;

enum LearningGroupProvider: string
{
    case Telegram = 'telegram';
    case WhatsApp = 'whatsapp';
    case Discord = 'discord';

    public function label(): string
    {
        return match ($this) {
            self::Telegram => 'Telegram',
            self::WhatsApp => 'WhatsApp',
            self::Discord => 'Discord',
        };
    }
}
