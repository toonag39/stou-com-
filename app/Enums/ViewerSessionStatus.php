<?php

namespace App\Enums;

enum ViewerSessionStatus: string
{
    case ONLINE = 'online';
    case READY = 'ready';
    case OFFLINE = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::ONLINE => 'ออนไลน์',
            self::READY => 'พร้อมปฏิบัติหน้าที่',
            self::OFFLINE => 'ออฟไลน์',
        };
    }
}
