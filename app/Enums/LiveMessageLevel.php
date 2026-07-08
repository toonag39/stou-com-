<?php

namespace App\Enums;

enum LiveMessageLevel: string
{
    case INFORMATION = 'information';
    case NOTICE = 'notice';
    case WARNING = 'warning';
    case EMERGENCY = 'emergency';

    public function label(): string
    {
        return match ($this) {
            self::INFORMATION => 'ข้อมูลทั่วไป',
            self::NOTICE => 'ประกาศ',
            self::WARNING => 'แจ้งเตือน',
            self::EMERGENCY => 'ฉุกเฉิน',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::INFORMATION => 'text-bg-info',
            self::NOTICE => 'text-bg-primary',
            self::WARNING => 'text-bg-warning',
            self::EMERGENCY => 'text-bg-danger',
        };
    }
}
