<?php

namespace Tests\Feature\Admin;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_admin_can_view_system_settings(): void
    {
        $admin = User::factory()->systemAdmin()->create();

        $this->actingAs($admin)
            ->get(route('system.settings'))
            ->assertOk()
            ->assertSee('ตั้งค่าระบบ')
            ->assertSee('ชื่อระบบ')
            ->assertSee('ชื่อรองของระบบ')
            ->assertSee('คำอธิบายระบบ')
            ->assertSee('ข้อความสถานะระบบ')
            ->assertSee('ข้อความท้ายจอ Display')
            ->assertSee('รอบดึงข้อมูล Display')
            ->assertSee('ความเร็วเสียงประกาศ');

        $this->assertDatabaseHas('app_settings', [
            'key' => 'system_name',
            'value' => 'ระบบควบคุมการสอบออนไลน์',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'voice_speech_rate',
            'value' => '0.95',
        ]);
    }

    public function test_system_admin_can_update_system_settings(): void
    {
        $admin = User::factory()->systemAdmin()->create();

        $this->actingAs($admin)->get(route('system.settings'))->assertOk();

        $payload = AppSetting::query()
            ->pluck('value', 'key')
            ->all();
        $payload['system_name'] = 'ระบบ Command Center';
        $payload['organization_name'] = 'STOU Custom Unit';
        $payload['system_subtitle'] = 'Mission Board';
        $payload['system_description'] = 'ศูนย์ควบคุมการสอบชุดใหม่';
        $payload['system_status_label'] = 'พร้อมใช้งาน';
        $payload['display_footer_text'] = 'ศูนย์กลางประกาศสด';
        $payload['polling_interval_seconds'] = '5';
        $payload['voice_speech_rate'] = '1.15';
        $payload['voice_speech_pitch'] = '0.85';

        $this->actingAs($admin)
            ->put(route('system.settings.update'), [
                'settings' => $payload,
            ])
            ->assertRedirect(route('system.settings'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('app_settings', [
            'key' => 'system_name',
            'value' => 'ระบบ Command Center',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'organization_name',
            'value' => 'STOU Custom Unit',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'system_subtitle',
            'value' => 'Mission Board',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'system_description',
            'value' => 'ศูนย์ควบคุมการสอบชุดใหม่',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'system_status_label',
            'value' => 'พร้อมใช้งาน',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'display_footer_text',
            'value' => 'ศูนย์กลางประกาศสด',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'polling_interval_seconds',
            'value' => '5',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'voice_speech_rate',
            'value' => '1.15',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'voice_speech_pitch',
            'value' => '0.85',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'system_settings.update',
            'module' => 'system_settings',
        ]);
    }

    public function test_updated_public_settings_are_shown_on_system_pages(): void
    {
        $admin = User::factory()->systemAdmin()->create();

        $this->actingAs($admin)->get(route('system.settings'))->assertOk();

        $payload = AppSetting::query()
            ->pluck('value', 'key')
            ->all();
        $payload['system_name'] = 'STOU Command Center';
        $payload['organization_name'] = 'สำนักทดสอบระบบ';
        $payload['system_subtitle'] = 'Control Room';
        $payload['system_description'] = 'ระบบควบคุมการสอบแบบรวมศูนย์';
        $payload['system_status_label'] = 'เปิดใช้งาน';
        $payload['display_footer_text'] = 'ข้อความกลางจอ Display';

        $this->actingAs($admin)
            ->put(route('system.settings.update'), [
                'settings' => $payload,
            ])
            ->assertRedirect(route('system.settings'));

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('STOU Command Center')
            ->assertSee('Control Room')
            ->assertSee('เปิดใช้งาน');

        auth()->logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('STOU Command Center')
            ->assertSee('Control Room')
            ->assertSee('ระบบควบคุมการสอบแบบรวมศูนย์')
            ->assertSee('สำนักทดสอบระบบ');

        $this->get(route('display.presentation'))
            ->assertOk()
            ->assertSee('Presentation Display | STOU Command Center')
            ->assertSee('STOU Command Center');
    }

    public function test_management_admin_cannot_view_system_settings(): void
    {
        $user = User::factory()->managementAdmin()->create();

        $this->actingAs($user)
            ->get(route('system.settings'))
            ->assertForbidden();
    }
}
