<?php

namespace App\Enums;

enum SceneType: string
{
    case EXAM_INFORMATION = 'exam_information';
    case EXAM_COUNTDOWN = 'exam_countdown';
    case SUBMISSION_COUNTDOWN = 'submission_countdown';
    case TEXT_ANNOUNCEMENT = 'text_announcement';
    case IMAGE_ANNOUNCEMENT = 'image_announcement';
    case CONTACT_CHANNELS = 'contact_channels';
    case EMERGENCY = 'emergency';

    public function label(): string
    {
        return match ($this) {
            self::EXAM_INFORMATION => 'ข้อมูลการสอบ',
            self::EXAM_COUNTDOWN => 'นับถอยหลังเวลาสอบ',
            self::SUBMISSION_COUNTDOWN => 'นับถอยหลังส่งข้อสอบ',
            self::TEXT_ANNOUNCEMENT => 'ประกาศข้อความ',
            self::IMAGE_ANNOUNCEMENT => 'ประกาศรูปภาพ',
            self::CONTACT_CHANNELS => 'ช่องทางติดต่อ',
            self::EMERGENCY => 'ฉุกเฉิน',
        };
    }
}
