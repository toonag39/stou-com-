<?php

namespace App\Enums;

enum ExamQuestionStatus: string
{
    case NEW = 'new';
    case ANSWERED = 'answered';

    public function label(): string
    {
        return match ($this) {
            self::NEW => 'รอตอบ',
            self::ANSWERED => 'ตอบแล้ว',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NEW => 'text-bg-warning',
            self::ANSWERED => 'text-bg-success',
        };
    }
}
