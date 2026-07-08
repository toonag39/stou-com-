<?php

namespace App\Enums;

enum DisplayMode: string
{
    case MANUAL = 'manual';
    case AUTO_PLAYLIST = 'auto_playlist';
    case EMERGENCY = 'emergency';

    public function label(): string
    {
        return match ($this) {
            self::MANUAL => 'ควบคุมด้วยตนเอง',
            self::AUTO_PLAYLIST => 'เล่นอัตโนมัติ',
            self::EMERGENCY => 'สถานการณ์ฉุกเฉิน',
        };
    }
}
