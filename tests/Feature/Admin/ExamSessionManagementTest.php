<?php

namespace Tests\Feature\Admin;

use App\Enums\ExamSessionStatus;
use App\Models\ExamSession;
use App\Models\ImageAnnouncement;
use App\Models\TextAnnouncement;
use App\Models\User;
use App\Models\VoiceBroadcast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExamSessionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_admin_can_view_exam_sessions(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        ExamSession::factory()->create([
            'display_title' => 'รอบสอบสำหรับทดสอบ',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.exam-sessions.index'))
            ->assertOk()
            ->assertSee('จัดการรอบสอบ')
            ->assertSee('รอบสอบสำหรับทดสอบ');
    }

    public function test_executive_cannot_manage_exam_sessions(): void
    {
        $executive = User::factory()->executive()->create();

        $this->actingAs($executive)
            ->get(route('admin.exam-sessions.index'))
            ->assertForbidden();
    }

    public function test_management_admin_can_create_exam_session_with_hashed_viewer_password(): void
    {
        $admin = User::factory()->managementAdmin()->create();

        $response = $this->actingAs($admin)
            ->post(route('admin.exam-sessions.store'), $this->validPayload([
                'exam_type' => 'สอบไล่',
                'semester' => 'ภาคต้น',
                'academic_year' => '2569',
                'round_name' => 'รอบเช้า',
                'viewer_shared_password' => 'SharedViewer123',
            ]));

        $response
            ->assertRedirect(route('admin.exam-sessions.index'))
            ->assertSessionHas('success');

        $examSession = ExamSession::query()
            ->where('display_title', 'สอบไล่ ภาคต้น 2569 รอบเช้า')
            ->firstOrFail();

        $this->assertTrue(Hash::check('SharedViewer123', $examSession->viewer_shared_password_hash));
        $this->assertSame($admin->id, $examSession->created_by);
        $this->assertSame(ExamSessionStatus::DRAFT, $examSession->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'exam_sessions.create',
            'module' => 'exam_management',
            'target_type' => $examSession->getMorphClass(),
            'target_id' => $examSession->id,
        ]);
    }

    public function test_management_admin_can_update_exam_session_without_changing_viewer_password(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
            'viewer_shared_password_hash' => Hash::make('OriginalViewer123'),
        ]);

        $response = $this->actingAs($admin)
            ->put(route('admin.exam-sessions.update', $examSession), $this->validPayload([
                'exam_type' => 'สอบซ่อม',
                'semester' => 'ภาคปลาย',
                'academic_year' => '2570',
                'round_name' => 'รอบบ่าย',
                'viewer_shared_password' => null,
            ]));

        $response
            ->assertRedirect(route('admin.exam-sessions.index'))
            ->assertSessionHas('success');

        $examSession->refresh();

        $this->assertSame('สอบซ่อม ภาคปลาย 2570 รอบบ่าย', $examSession->display_title);
        $this->assertTrue(Hash::check('OriginalViewer123', $examSession->viewer_shared_password_hash));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'exam_sessions.update',
            'module' => 'exam_management',
            'target_type' => $examSession->getMorphClass(),
            'target_id' => $examSession->id,
        ]);
    }

    public function test_management_admin_can_start_pause_resume_and_end_exam_session(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.exam-sessions.start', $examSession))
            ->assertSessionHas('success');

        $this->assertSame(ExamSessionStatus::ACTIVE, $examSession->refresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.exam-sessions.pause', $examSession))
            ->assertSessionHas('success');

        $this->assertSame(ExamSessionStatus::PAUSED, $examSession->refresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.exam-sessions.resume', $examSession))
            ->assertSessionHas('success');

        $this->assertSame(ExamSessionStatus::RESUMED, $examSession->refresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.exam-sessions.end', $examSession))
            ->assertSessionHas('success');

        $this->assertSame(ExamSessionStatus::ENDED, $examSession->refresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'exam_sessions.status_changed',
            'module' => 'exam_management',
            'target_type' => $examSession->getMorphClass(),
            'target_id' => $examSession->id,
        ]);
    }

    public function test_management_admin_can_view_ended_exam_session_details(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->ended()->create([
            'display_title' => 'สอบไล่ ภาคต้น 2569 รอบเช้า',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.exam-sessions.show', $examSession))
            ->assertOk()
            ->assertSee('รายละเอียดรอบสอบ')
            ->assertSee('สอบไล่ ภาคต้น 2569 รอบเช้า')
            ->assertSee('สิ้นสุดแล้ว');
    }

    public function test_management_admin_cannot_edit_ended_exam_session(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->ended()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.exam-sessions.edit', $examSession))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.exam-sessions.update', $examSession), $this->validPayload([
                'exam_type' => 'สอบซ่อม',
                'viewer_shared_password' => null,
            ]))
            ->assertForbidden();
    }

    public function test_system_admin_can_edit_ended_exam_session(): void
    {
        $systemAdmin = User::factory()->systemAdmin()->create();
        $examSession = ExamSession::factory()->ended()->create([
            'created_by' => $systemAdmin->id,
            'updated_by' => $systemAdmin->id,
        ]);

        $this->actingAs($systemAdmin)
            ->get(route('admin.exam-sessions.edit', $examSession))
            ->assertOk();

        $this->actingAs($systemAdmin)
            ->put(route('admin.exam-sessions.update', $examSession), $this->validPayload([
                'exam_type' => 'สอบซ่อม',
                'semester' => 'ภาคปลาย',
                'academic_year' => '2570',
                'round_name' => 'รอบบ่าย',
                'viewer_shared_password' => null,
            ]))
            ->assertRedirect(route('admin.exam-sessions.index'))
            ->assertSessionHas('success');

        $this->assertSame(
            'สอบซ่อม ภาคปลาย 2570 รอบบ่าย',
            $examSession->refresh()->display_title,
        );
    }

    public function test_exam_session_requires_valid_time_order(): void
    {
        $admin = User::factory()->managementAdmin()->create();

        $this->actingAs($admin)
            ->post(route('admin.exam-sessions.store'), $this->validPayload([
                'end_time' => '2026-07-03 08:00:00',
            ]))
            ->assertSessionHasErrors('end_time');
    }

    public function test_management_admin_can_copy_exam_session_with_session_data_and_edit_copy(): void
    {
        Storage::fake('public');

        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'display_title' => 'สอบไล่ ภาคต้น 2569 รอบเช้า',
            'round_name' => 'รอบเช้า',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        Storage::disk('public')->put('announcements/source.png', 'image-content');
        Storage::disk('public')->put('voice-broadcasts/source.mp3', 'audio-content');
        Storage::disk('public')->put('contact-channels/source.png', 'qr-content');

        TextAnnouncement::query()->create([
            'exam_session_id' => $examSession->id,
            'title' => 'ประกาศต้นทาง',
            'body' => 'ข้อความต้นทาง',
            'level' => 'notice',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        ImageAnnouncement::query()->create([
            'exam_session_id' => $examSession->id,
            'title' => 'รูปต้นทาง',
            'image_path' => 'announcements/source.png',
            'display_mode' => 'fit',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        VoiceBroadcast::query()->create([
            'exam_session_id' => $examSession->id,
            'message_text' => 'เสียงต้นทาง',
            'audio_path' => 'voice-broadcasts/source.mp3',
            'level' => 'notice',
            'status' => 'published',
            'published_at' => now(),
            'created_by' => $admin->id,
        ]);
        $examSession->contactChannels()->create([
            'type' => 'line',
            'label' => 'Line Support',
            'value' => '@stou',
            'qr_image_path' => 'contact-channels/source.png',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.exam-sessions.copy', $examSession));

        $copy = ExamSession::query()
            ->where('display_title', 'สอบไล่ ภาคต้น 2569 รอบเช้า (สำเนา)')
            ->firstOrFail();

        $response
            ->assertRedirect(route('admin.exam-sessions.edit', $copy))
            ->assertSessionHas('success');

        $this->assertSame(ExamSessionStatus::DRAFT, $copy->status);
        $this->assertSame(1, $copy->textAnnouncements()->count());
        $this->assertSame(1, $copy->imageAnnouncements()->count());
        $this->assertSame(1, $copy->voiceBroadcasts()->count());
        $this->assertSame(1, $copy->contactChannels()->count());
        $this->assertSame('draft', $copy->voiceBroadcasts()->firstOrFail()->status);
        Storage::disk('public')->assertExists($copy->imageAnnouncements()->firstOrFail()->image_path);
        Storage::disk('public')->assertExists($copy->voiceBroadcasts()->firstOrFail()->audio_path);
        Storage::disk('public')->assertExists($copy->contactChannels()->firstOrFail()->qr_image_path);

        $this->actingAs($admin)
            ->put(route('admin.exam-sessions.update', $copy), $this->validPayload([
                'round_name' => 'รอบคัดลอก',
                'viewer_shared_password' => null,
            ]))
            ->assertRedirect(route('admin.exam-sessions.index'));

        $this->assertSame('สอบไล่ ภาคต้น 2569 รอบคัดลอก', $copy->refresh()->display_title);
    }

    public function test_only_system_admin_can_delete_exam_session(): void
    {
        $systemAdmin = User::factory()->systemAdmin()->create();
        $managementAdmin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'created_by' => $systemAdmin->id,
            'updated_by' => $systemAdmin->id,
        ]);

        $this->actingAs($managementAdmin)
            ->delete(route('admin.exam-sessions.destroy', $examSession))
            ->assertForbidden();

        $this->actingAs($systemAdmin)
            ->delete(route('admin.exam-sessions.destroy', $examSession))
            ->assertRedirect(route('admin.exam-sessions.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('exam_sessions', [
            'id' => $examSession->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $systemAdmin->id,
            'action' => 'exam_sessions.delete',
            'module' => 'exam_management',
            'exam_session_id' => $examSession->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'academic_year' => '2569',
            'semester' => 'ภาคต้น',
            'exam_type' => 'สอบไล่',
            'exam_date' => '2026-07-03',
            'round_name' => 'รอบเช้า',
            'start_time' => '2026-07-03 09:00:00',
            'end_time' => '2026-07-03 12:00:00',
            'submission_end_time' => '2026-07-03 12:30:00',
            'viewer_shared_password' => 'ViewerPass123',
        ], $overrides);
    }
}
