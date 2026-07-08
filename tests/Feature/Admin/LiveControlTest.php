<?php

namespace Tests\Feature\Admin;

use App\Enums\LiveMessageLevel;
use App\Models\DisplayState;
use App\Models\ExamSession;
use App\Models\LiveMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_admin_can_view_live_control_center(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.control-center', ['exam_session_id' => $examSession->id]))
            ->assertOk()
            ->assertSee('ศูนย์ควบคุมสด')
            ->assertSee('ข้อมูลการสอบ');

        $this->assertDatabaseHas('display_states', [
            'exam_session_id' => $examSession->id,
            'mode' => 'manual',
        ]);
    }

    public function test_executive_cannot_view_live_control_center(): void
    {
        $executive = User::factory()->executive()->create();

        $this->actingAs($executive)
            ->get(route('admin.control-center'))
            ->assertForbidden();
    }

    public function test_management_admin_can_change_current_scene(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.control-center', ['exam_session_id' => $examSession->id]))
            ->assertOk();

        $scene = $examSession->scenes()
            ->where('code', 'submission-countdown')
            ->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.live-control.scene'), [
                'exam_session_id' => $examSession->id,
                'scene_id' => $scene->id,
            ])
            ->assertRedirect(route('admin.control-center', ['exam_session_id' => $examSession->id]))
            ->assertSessionHas('success');

        $this->assertSame(
            $scene->id,
            DisplayState::query()->where('exam_session_id', $examSession->id)->value('current_scene_id'),
        );

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'scene.changed',
            'module' => 'live_control',
        ]);
    }

    public function test_management_admin_can_publish_live_message(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.live-control.messages.store'), [
                'exam_session_id' => $examSession->id,
                'message' => 'กรุณาตรวจสอบความพร้อมของเสียงประกาศ',
                'level' => LiveMessageLevel::WARNING->value,
            ])
            ->assertRedirect(route('admin.control-center', ['exam_session_id' => $examSession->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('live_messages', [
            'exam_session_id' => $examSession->id,
            'message' => 'กรุณาตรวจสอบความพร้อมของเสียงประกาศ',
            'level' => LiveMessageLevel::WARNING->value,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'message.published',
            'module' => 'live_control',
        ]);
    }

    public function test_publishing_new_live_message_disables_previous_message(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $oldMessage = LiveMessage::query()->create([
            'exam_session_id' => $examSession->id,
            'message' => 'ข้อความเดิม',
            'level' => LiveMessageLevel::INFORMATION,
            'starts_at' => now(),
            'is_active' => true,
            'created_by' => $admin->id,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.live-control.messages.store'), [
                'exam_session_id' => $examSession->id,
                'message' => 'ข้อความใหม่',
                'level' => LiveMessageLevel::NOTICE->value,
            ])
            ->assertSessionHas('success');

        $this->assertFalse($oldMessage->refresh()->is_active);
        $this->assertTrue(
            LiveMessage::query()
                ->where('exam_session_id', $examSession->id)
                ->where('message', 'ข้อความใหม่')
                ->where('is_active', true)
                ->exists(),
        );
    }

    public function test_management_admin_can_disable_live_message(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $liveMessage = LiveMessage::query()->create([
            'exam_session_id' => $examSession->id,
            'message' => 'ข้อความที่ต้องปิด',
            'level' => LiveMessageLevel::NOTICE,
            'starts_at' => now(),
            'is_active' => true,
            'created_by' => $admin->id,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.live-control.messages.disable', $liveMessage))
            ->assertRedirect(route('admin.control-center', ['exam_session_id' => $examSession->id]))
            ->assertSessionHas('success');

        $this->assertFalse($liveMessage->refresh()->is_active);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'message.disabled',
            'module' => 'live_control',
        ]);
    }

    public function test_management_admin_can_update_active_live_message(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $liveMessage = LiveMessage::query()->create([
            'exam_session_id' => $examSession->id,
            'message' => 'ข้อความฉุกเฉินเดิม',
            'level' => LiveMessageLevel::EMERGENCY,
            'starts_at' => now(),
            'is_active' => true,
            'created_by' => $admin->id,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.live-control.messages.update', $liveMessage), [
                'message' => 'ข้อความฉุกเฉินที่แก้ไขแล้ว',
                'level' => LiveMessageLevel::WARNING->value,
            ])
            ->assertRedirect(route('admin.control-center', ['exam_session_id' => $examSession->id]))
            ->assertSessionHas('success');

        $liveMessage->refresh();

        $this->assertSame('ข้อความฉุกเฉินที่แก้ไขแล้ว', $liveMessage->message);
        $this->assertSame(LiveMessageLevel::WARNING, $liveMessage->level);
        $this->assertTrue($liveMessage->is_active);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'message.updated',
            'module' => 'live_control',
        ]);
    }
}
