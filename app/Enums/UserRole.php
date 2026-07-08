<?php

namespace App\Enums;

enum UserRole: string
{
    case SYSTEM_ADMIN = 'system_admin';
    case MANAGEMENT_ADMIN = 'management_admin';
    case QUESTION_COMMITTEE = 'question_committee';
    case EXECUTIVE = 'executive';

    public function label(): string
    {
        return match ($this) {
            self::SYSTEM_ADMIN => 'แอดมิน',
            self::MANAGEMENT_ADMIN => 'ผู้จัดการสอบ',
            self::QUESTION_COMMITTEE => 'กรรมการตอบคำถาม',
            self::EXECUTIVE => 'ผู้บริหาร',
        };
    }

    public function canOperateCommandCenter(): bool
    {
        return in_array($this, [
            self::SYSTEM_ADMIN,
            self::MANAGEMENT_ADMIN,
        ], true);
    }

    public function canAnswerQuestions(): bool
    {
        return in_array($this, [
            self::SYSTEM_ADMIN,
            self::MANAGEMENT_ADMIN,
            self::QUESTION_COMMITTEE,
        ], true);
    }

    public function canForceDelete(): bool
    {
        return $this === self::SYSTEM_ADMIN;
    }
}
