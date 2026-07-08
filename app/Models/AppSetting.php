<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AppSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'label',
        'description',
    ];

    public static function defaults(): array
    {
        return [
            [
                'key' => 'system_name',
                'value' => 'ระบบควบคุมการสอบออนไลน์',
                'type' => 'string',
                'group' => 'general',
                'label' => 'ชื่อระบบ',
                'description' => 'ชื่อที่ใช้แสดงในหน้าระบบและรายงาน',
            ],
            [
                'key' => 'organization_name',
                'value' => 'มหาวิทยาลัยสุโขทัยธรรมาธิราช',
                'type' => 'string',
                'group' => 'general',
                'label' => 'ชื่อหน่วยงาน',
                'description' => 'ชื่อหน่วยงานเจ้าของระบบ',
            ],
            [
                'key' => 'system_subtitle',
                'value' => 'Project ORION',
                'type' => 'string',
                'group' => 'general',
                'label' => 'ชื่อรองของระบบ',
                'description' => 'ข้อความสั้นใต้ชื่อระบบ เช่น ชื่อโครงการหรือชื่อศูนย์งาน',
            ],
            [
                'key' => 'system_description',
                'value' => 'ระบบศูนย์ควบคุมการสื่อสารการสอบออนไลน์',
                'type' => 'string',
                'group' => 'general',
                'label' => 'คำอธิบายระบบ',
                'description' => 'คำอธิบายที่ใช้ในหน้าเข้าสู่ระบบและ metadata',
            ],
            [
                'key' => 'system_status_label',
                'value' => 'ระบบออนไลน์',
                'type' => 'string',
                'group' => 'general',
                'label' => 'ข้อความสถานะระบบ',
                'description' => 'ข้อความสถานะที่แสดงบนแถบด้านบนของระบบผู้ดูแล',
            ],
            [
                'key' => 'display_footer_text',
                'value' => 'ศูนย์ควบคุมการสอบออนไลน์',
                'type' => 'string',
                'group' => 'display',
                'label' => 'ข้อความท้ายจอ Display',
                'description' => 'ข้อความกลางสำหรับจอแสดงผล',
            ],
            [
                'key' => 'polling_interval_seconds',
                'value' => '3',
                'type' => 'integer',
                'group' => 'display',
                'label' => 'รอบดึงข้อมูล Display (วินาที)',
                'description' => 'ระยะเวลาที่จอ Display และ Viewer ดึงข้อมูลจาก API',
            ],
            [
                'key' => 'voice_speech_rate',
                'value' => '0.95',
                'type' => 'decimal',
                'group' => 'voice',
                'label' => 'ความเร็วเสียงประกาศ',
                'description' => 'อัตราการอ่านข้อความเสียงประกาศบน Viewer เช่น 0.8 ถึง 1.2',
            ],
            [
                'key' => 'voice_speech_pitch',
                'value' => '1',
                'type' => 'decimal',
                'group' => 'voice',
                'label' => 'โทนเสียงประกาศ',
                'description' => 'ระดับโทนเสียงของ browser speech synthesis เช่น 0.8 ถึง 1.2',
            ],
            [
                'key' => 'default_timezone',
                'value' => 'Asia/Bangkok',
                'type' => 'string',
                'group' => 'general',
                'label' => 'Timezone',
                'description' => 'เขตเวลาหลักของระบบ',
            ],
        ];
    }

    public static function defaultValue(string $key, ?string $fallback = null): ?string
    {
        $default = collect(self::defaults())->firstWhere('key', $key);

        return $default['value'] ?? $fallback;
    }

    public static function valueFor(string $key, ?string $fallback = null): ?string
    {
        try {
            if (! Schema::hasTable('app_settings')) {
                return self::defaultValue($key, $fallback);
            }

            return self::query()->where('key', $key)->value('value')
                ?? self::defaultValue($key, $fallback);
        } catch (Throwable) {
            return self::defaultValue($key, $fallback);
        }
    }

    /**
     * @return array<string, string|null>
     */
    public static function publicValues(): array
    {
        $keys = [
            'system_name',
            'organization_name',
            'system_subtitle',
            'system_description',
            'system_status_label',
            'display_footer_text',
            'default_timezone',
        ];

        try {
            if (! Schema::hasTable('app_settings')) {
                return collect($keys)
                    ->mapWithKeys(fn (string $key): array => [$key => self::defaultValue($key)])
                    ->all();
            }

            $values = self::query()
                ->whereIn('key', $keys)
                ->pluck('value', 'key');

            return collect($keys)
                ->mapWithKeys(fn (string $key): array => [
                    $key => $values->get($key, self::defaultValue($key)),
                ])
                ->all();
        } catch (Throwable) {
            return collect($keys)
                ->mapWithKeys(fn (string $key): array => [$key => self::defaultValue($key)])
                ->all();
        }
    }
}
