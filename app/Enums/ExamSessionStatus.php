<?php

namespace App\Enums;

enum ExamSessionStatus: string
{
    case DRAFT = 'draft';
    case NOT_STARTED = 'not_started';
    case ACTIVE = 'active';
    case PAUSED = 'paused';
    case RESUMED = 'resumed';
    case ENDED = 'ended';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'แบบร่าง',
            self::NOT_STARTED => 'ยังไม่เริ่มสอบ',
            self::ACTIVE => 'กำลังสอบ',
            self::PAUSED => 'หยุดชั่วคราว',
            self::RESUMED => 'กลับมาดำเนินการ',
            self::ENDED => 'สิ้นสุดแล้ว',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DRAFT => 'text-bg-secondary',
            self::NOT_STARTED => 'text-bg-info',
            self::ACTIVE,
            self::RESUMED => 'text-bg-success',
            self::PAUSED => 'text-bg-warning',
            self::ENDED => 'text-bg-dark',
        };
    }

    public function canStart(): bool
    {
        return in_array($this, [
            self::DRAFT,
            self::NOT_STARTED,
            self::PAUSED,
        ], true);
    }

    public function canPause(): bool
    {
        return in_array($this, [
            self::ACTIVE,
            self::RESUMED,
        ], true);
    }

    public function canResume(): bool
    {
        return $this === self::PAUSED;
    }

    public function canEnd(): bool
    {
        return $this !== self::ENDED;
    }
}
