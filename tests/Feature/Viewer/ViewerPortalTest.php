<?php

namespace Tests\Feature\Viewer;

use App\Enums\ExamSessionStatus;
use App\Enums\ViewerSessionStatus;
use App\Models\ExamSession;
use App\Models\ImageAnnouncement;
use App\Models\TextAnnouncement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ViewerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_can_open_login_page(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        ExamSession::factory()->create([
            'display_title' => 'สอบไล่ ภาคต้น 2569 รอบเช้า',
            'status' => ExamSessionStatus::ACTIVE,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->get(route('viewer.login'))
            ->assertOk()
            ->assertSee('Viewer Portal')
            ->assertSee('สอบไล่ ภาคต้น 2569 รอบเช้า');
    }

    public function test_viewer_can_login_with_shared_password(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'viewer_shared_password_hash' => Hash::make('ViewerPass123'),
            'status' => ExamSessionStatus::ACTIVE,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $response = $this->post(route('viewer.login.store'), [
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานี A1',
            'viewer_password' => 'ViewerPass123',
        ]);

        $response
            ->assertRedirect(route('viewer.dashboard'))
            ->assertSessionHas('viewer_session_token')
            ->assertSessionHas('viewer_session_id');

        $this->assertDatabaseHas('viewer_sessions', [
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานี A1',
            'status' => ViewerSessionStatus::ONLINE->value,
            'audio_enabled' => false,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'viewer.login',
            'module' => 'viewer_portal',
        ]);
    }

    public function test_viewer_role_uses_viewer_portal_not_admin_account_routes(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
            'viewer_shared_password_hash' => Hash::make('ViewerPass123'),
        ]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->get(route('admin.control-center'))
            ->assertRedirect(route('login'));

        $this->post(route('viewer.login.store'), [
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานีกรรมการคุมสอบ',
            'viewer_password' => 'ViewerPass123',
        ])->assertRedirect(route('viewer.dashboard'));

        $this->get(route('viewer.dashboard'))
            ->assertOk()
            ->assertSee('สถานีกรรมการคุมสอบ');
    }

    public function test_viewer_login_rejects_wrong_password(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'viewer_shared_password_hash' => Hash::make('ViewerPass123'),
            'status' => ExamSessionStatus::ACTIVE,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->post(route('viewer.login.store'), [
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานี A1',
            'viewer_password' => 'wrong-password',
        ])->assertSessionHasErrors('viewer_password');
    }

    public function test_viewer_can_enter_duty_station(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'viewer_shared_password_hash' => Hash::make('ViewerPass123'),
            'status' => ExamSessionStatus::ACTIVE,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->post(route('viewer.login.store'), [
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานี A1',
            'viewer_password' => 'ViewerPass123',
        ]);

        $this->post(route('viewer.enter-duty'))
            ->assertRedirect(route('viewer.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('viewer_sessions', [
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานี A1',
            'status' => ViewerSessionStatus::READY->value,
            'audio_enabled' => true,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'viewer.ready',
            'module' => 'viewer_portal',
        ]);
    }

    public function test_ready_viewer_can_open_audio_unlock_control(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'viewer_shared_password_hash' => Hash::make('ViewerPass123'),
            'status' => ExamSessionStatus::ACTIVE,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->post(route('viewer.login.store'), [
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานี A1',
            'viewer_password' => 'ViewerPass123',
        ]);

        $this->post(route('viewer.enter-duty'));

        $this->get(route('viewer.dashboard'))
            ->assertOk()
            ->assertSee('เปิด/ทดสอบเสียงประกาศ')
            ->assertSee('viewer-audio-unlock', false)
            ->assertSee('เล่นเสียงประกาศล่าสุด')
            ->assertSee('viewer-voice-replay', false)
            ->assertSee('viewer-announcements', false)
            ->assertSee('viewer-text-announcements', false)
            ->assertSee('viewer-image-announcements', false);
    }

    public function test_viewer_current_api_returns_viewer_and_exam_payload(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'viewer_shared_password_hash' => Hash::make('ViewerPass123'),
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->post(route('viewer.login.store'), [
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานี A1',
            'viewer_password' => 'ViewerPass123',
        ]);

        $token = session('viewer_session_token');

        $this
            ->withHeader('Authorization', "Bearer {$token}")
            ->getJson(route('api.viewer.current'))
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('exam_session.id', $examSession->id)
            ->assertJsonPath('viewer_session.workstation_name', 'สถานี A1')
            ->assertJsonPath('viewer_session.status.value', 'online');
    }

    public function test_viewer_current_api_returns_active_text_and_image_announcements(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'viewer_shared_password_hash' => Hash::make('ViewerPass123'),
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        TextAnnouncement::query()->create([
            'exam_session_id' => $examSession->id,
            'title' => 'ประกาศหน้าห้องสอบ',
            'body' => 'โปรดตรวจสอบรายชื่อก่อนเริ่มสอบ',
            'level' => 'warning',
            'font_size' => 48,
            'text_align' => 'center',
            'display_order' => 1,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        ImageAnnouncement::query()->create([
            'exam_session_id' => $examSession->id,
            'title' => 'แผนผังห้องสอบ',
            'image_path' => 'announcements/room-map.png',
            'display_mode' => 'fit',
            'display_order' => 2,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $this->post(route('viewer.login.store'), [
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานี A1',
            'viewer_password' => 'ViewerPass123',
        ]);

        $token = session('viewer_session_token');

        $this
            ->withHeader('Authorization', "Bearer {$token}")
            ->getJson(route('api.viewer.current'))
            ->assertOk()
            ->assertJsonPath('text_announcements.0.title', 'ประกาศหน้าห้องสอบ')
            ->assertJsonPath('text_announcements.0.body', 'โปรดตรวจสอบรายชื่อก่อนเริ่มสอบ')
            ->assertJsonPath('image_announcements.0.title', 'แผนผังห้องสอบ')
            ->assertJsonPath('image_announcements.0.image_url', 'http://127.0.0.1:8000/storage/announcements/room-map.png');
    }

    public function test_viewer_can_logout(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'viewer_shared_password_hash' => Hash::make('ViewerPass123'),
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->post(route('viewer.login.store'), [
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานี A1',
            'viewer_password' => 'ViewerPass123',
        ]);

        $this->post(route('viewer.logout'))
            ->assertRedirect(route('viewer.login'))
            ->assertSessionMissing('viewer_session_token');

        $this->assertDatabaseHas('viewer_sessions', [
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานี A1',
            'status' => ViewerSessionStatus::OFFLINE->value,
        ]);
    }
}
