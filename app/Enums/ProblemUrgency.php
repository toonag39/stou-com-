<?php

namespace App\Enums;

enum ProblemUrgency: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';
    case CRITICAL = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'ต่ำ',
            self::MEDIUM => 'ปานกลาง',
            self::HIGH => 'สูง',
            self::CRITICAL => 'วิกฤต',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::LOW => 'text-bg-secondary',
            self::MEDIUM => 'text-bg-info',
            self::HIGH => 'text-bg-warning',
            self::CRITICAL => 'text-bg-danger',
        };
    }
}
