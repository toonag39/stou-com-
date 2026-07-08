<?php

namespace Tests\Feature\Api;

use App\Enums\ExamSessionStatus;
use App\Enums\LiveMessageLevel;
use App\Models\DisplayState;
use App\Models\ExamSession;
use App\Models\LiveMessage;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisplayCurrentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_display_current_returns_empty_payload_when_no_exam_session_exists(): void
    {
        $this->getJson(route('api.display.current'))
            ->assertOk()
            ->assertJsonPath('status', 'no_exam_session')
            ->assertJsonPath('exam_session', null)
            ->assertJsonPath('polling_interval_seconds', 3)
            ->assertJsonPath('settings.system_name', 'ระบบควบคุมการสอบออนไลน์')
            ->assertJsonPath('settings.display_footer_text', 'ศูนย์ควบคุมการสอบออนไลน์');
    }

    public function test_display_current_returns_exam_session_scene_countdown_and_live_message(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
            'start_time' => now()->subMinutes(10),
            'end_time' => now()->addMinutes(90),
            'submission_end_time' => now()->addMinutes(120),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.control-center', ['exam_session_id' => $examSession->id]))
            ->assertOk();

        AppSetting::query()->updateOrCreate(
            ['key' => 'display_footer_text'],
            [
                'value' => 'ข้อความท้ายจอจากระบบ',
                'type' => 'string',
                'group' => 'display',
                'label' => 'ข้อความท้ายจอ Display',
                'description' => 'ข้อความกลางสำหรับจอแสดงผล',
            ],
        );

        LiveMessage::query()->create([
            'exam_session_id' => $examSession->id,
            'message' => 'ข้อความสำหรับหน้าจอแสดงผล',
            'level' => LiveMessageLevel::NOTICE,
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addMinutes(10),
            'is_active' => true,
            'created_by' => $admin->id,
            'created_at' => now(),
        ]);

        $this->getJson(route('api.display.current', ['exam_session_id' => $examSession->id]))
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('polling_interval_seconds', 3)
            ->assertJsonPath('settings.display_footer_text', 'ข้อความท้ายจอจากระบบ')
            ->assertJsonPath('exam_session.id', $examSession->id)
            ->assertJsonPath('exam_session.status.value', 'active')
            ->assertJsonPath('current_scene.code', 'exam-information')
            ->assertJsonPath('display_state.mode.value', 'manual')
            ->assertJsonPath('countdown.is_exam_running', true)
            ->assertJsonPath('live_message.message', 'ข้อความสำหรับหน้าจอแสดงผล')
            ->assertJsonPath('live_message.level.value', 'notice')
            ->assertJsonStructure([
                'server_time',
                'exam_session' => [
                    'start_time',
                    'end_time',
                    'submission_end_time',
                ],
                'current_scene' => [
                    'layout',
                ],
                'countdown' => [
                    'seconds_until_exam_end',
                    'seconds_until_submission_end',
                ],
            ]);
    }

    public function test_display_current_ignores_expired_live_message(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        LiveMessage::query()->create([
            'exam_session_id' => $examSession->id,
            'message' => 'ข้อความหมดอายุ',
            'level' => LiveMessageLevel::WARNING,
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->subMinute(),
            'is_active' => true,
            'created_by' => $admin->id,
            'created_at' => now()->subMinutes(10),
        ]);

        $this->getJson(route('api.display.current', ['exam_session_id' => $examSession->id]))
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('live_message', null);
    }

    public function test_display_current_selects_active_exam_session_by_default(): void
    {
        $admin = User::factory()->managementAdmin()->create();

        ExamSession::factory()->ended()->create([
            'display_title' => 'รอบสอบสิ้นสุดแล้ว',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $activeExamSession = ExamSession::factory()->active()->create([
            'display_title' => 'รอบสอบที่กำลังใช้งาน',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->getJson(route('api.display.current'))
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('exam_session.id', $activeExamSession->id)
            ->assertJsonPath('exam_session.display_title', 'รอบสอบที่กำลังใช้งาน');
    }

    public function test_display_current_follows_most_recently_controlled_exam_session_by_default(): void
    {
        $admin = User::factory()->managementAdmin()->create();

        $resumedExamSession = ExamSession::factory()->create([
            'display_title' => 'รอบเช้าที่ควบคุมล่าสุด',
            'status' => ExamSessionStatus::RESUMED,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $activeExamSession = ExamSession::factory()->active()->create([
            'display_title' => 'รอบบ่ายที่กำลัง active',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.control-center', ['exam_session_id' => $activeExamSession->id]))
            ->assertOk();
        $this->actingAs($admin)
            ->get(route('admin.control-center', ['exam_session_id' => $resumedExamSession->id]))
            ->assertOk();

        DisplayState::query()
            ->where('exam_session_id', $activeExamSession->id)
            ->update(['updated_at' => now()->subMinute()]);
        DisplayState::query()
            ->where('exam_session_id', $resumedExamSession->id)
            ->update(['updated_at' => now()]);

        $this->getJson(route('api.display.current'))
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('exam_session.id', $resumedExamSession->id)
            ->assertJsonPath('exam_session.display_title', 'รอบเช้าที่ควบคุมล่าสุด');
    }
}
