<?php

namespace App\Enums;

enum ProblemReportStatus: string
{
    case NEW = 'new';
    case IN_PROGRESS = 'in_progress';
    case RESOLVED = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::NEW => 'ใหม่',
            self::IN_PROGRESS => 'กำลังดำเนินการ',
            self::RESOLVED => 'แก้ไขแล้ว',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NEW => 'text-bg-danger',
            self::IN_PROGRESS => 'text-bg-warning',
            self::RESOLVED => 'text-bg-success',
        };
    }
}
