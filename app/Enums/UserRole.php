<?php

namespace App\Enums;

enum UserRole: string
{
    case SYSTEM_ADMIN = 'system_admin';
    case MANAGEMENT_ADMIN = 'management_admin';
    case EXECUTIVE = 'executive';

    /**
     * ชื่อบทบาทภาษาไทย
     */
    public function label(): string
    {
        return match ($this) {
            self::SYSTEM_ADMIN => 'ผู้ดูแลระบบสูงสุด',
            self::MANAGEMENT_ADMIN => 'ผู้ควบคุมระบบ',
            self::EXECUTIVE => 'ผู้บริหาร',
        };
    }

    /**
     * ตรวจสอบว่าสามารถควบคุมระบบระหว่างสอบได้หรือไม่
     */
    public function canOperateCommandCenter(): bool
    {
        return in_array($this, [
            self::SYSTEM_ADMIN,
            self::MANAGEMENT_ADMIN,
        ], true);
    }

    /**
     * ตรวจสอบว่าสามารถลบข้อมูลถาวรได้หรือไม่
     */
    public function canForceDelete(): bool
    {
        return $this === self::SYSTEM_ADMIN;
    }
}
