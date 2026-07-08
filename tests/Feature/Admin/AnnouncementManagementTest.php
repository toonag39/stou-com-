<?php

namespace Tests\Feature\Admin;

use App\Models\DisplayState;
use App\Models\ExamSession;
use App\Models\ImageAnnouncement;
use App\Models\Scene;
use App\Models\TextAnnouncement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnouncementManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_admin_can_create_text_announcement(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.text-announcements.store'), [
                'exam_session_id' => $examSession->id,
                'title' => 'Exam Notice',
                'body' => 'Please keep your camera on.',
                'level' => 'notice',
                'font_size' => 56,
                'text_align' => 'center',
                'show_on_exam_countdown' => '1',
                'show_on_submission_countdown' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.announcements.index', [
                'exam_session_id' => $examSession->id,
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('text_announcements', [
            'exam_session_id' => $examSession->id,
            'title' => 'Exam Notice',
            'body' => 'Please keep your camera on.',
            'show_on_exam_countdown' => true,
            'show_on_submission_countdown' => true,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'text_announcement.create',
            'module' => 'announcements',
        ]);
    }

    public function test_management_admin_can_upload_copy_and_toggle_image_announcement(): void
    {
        Storage::fake('public');

        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.image-announcements.store'), [
                'exam_session_id' => $examSession->id,
                'title' => 'Room Map',
                'image' => UploadedFile::fake()->image('room-map.png', 1200, 800),
                'display_mode' => 'fit',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.announcements.index', [
                'exam_session_id' => $examSession->id,
            ]));

        $announcement = ImageAnnouncement::query()->firstOrFail();
        Storage::disk('public')->assertExists($announcement->image_path);

        $this->actingAs($admin)
            ->post(route('admin.image-announcements.copy', $announcement))
            ->assertRedirect(route('admin.announcements.index', [
                'exam_session_id' => $examSession->id,
            ]));

        $this->assertSame(2, ImageAnnouncement::query()->count());

        $this->actingAs($admin)
            ->post(route('admin.image-announcements.toggle', $announcement))
            ->assertRedirect(route('admin.announcements.index', [
                'exam_session_id' => $examSession->id,
            ]));

        $this->assertFalse($announcement->refresh()->is_active);
    }

    public function test_display_api_returns_active_text_announcement_for_text_scene(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.announcements.index', [
                'exam_session_id' => $examSession->id,
            ]))
            ->assertOk();

        $scene = Scene::query()
            ->where('exam_session_id', $examSession->id)
            ->where('code', 'text-announcement')
            ->firstOrFail();

        DisplayState::query()
            ->where('exam_session_id', $examSession->id)
            ->update(['current_scene_id' => $scene->id]);

        TextAnnouncement::query()->create([
            'exam_session_id' => $examSession->id,
            'title' => 'Final Reminder',
            'body' => 'Submit before time ends.',
            'level' => 'warning',
            'font_size' => 64,
            'text_align' => 'center',
            'is_active' => true,
            'is_pinned' => true,
            'show_on_exam_countdown' => true,
            'created_by' => $admin->id,
        ]);

        $this->getJson(route('api.display.current', [
            'exam_session_id' => $examSession->id,
        ]))
            ->assertOk()
            ->assertJsonPath('current_scene.code', 'text-announcement')
            ->assertJsonPath('announcement.type', 'text')
            ->assertJsonPath('announcement.title', 'Final Reminder')
            ->assertJsonPath('announcement.body', 'Submit before time ends.')
            ->assertJsonPath('announcement.level', 'warning')
            ->assertJsonPath('exam_countdown_messages.0.body', 'Submit before time ends.')
            ->assertJsonPath('exam_countdown_messages.0.font_size', 64)
            ->assertJsonCount(0, 'submission_countdown_messages');
    }

    public function test_management_admin_can_update_text_announcement_font_size_and_order(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $announcement = TextAnnouncement::query()->create([
            'exam_session_id' => $examSession->id,
            'title' => 'Calculator Notice',
            'body' => 'Course 99514 may use calculator.',
            'level' => 'notice',
            'font_size' => 48,
            'text_align' => 'center',
            'display_order' => 10,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.text-announcements.update', $announcement), [
                'title' => 'Calculator Notice',
                'body' => 'Course 99514 may use calculator.',
                'level' => 'notice',
                'font_size' => 62,
                'text_align' => 'center',
                'display_order' => 2,
                'show_on_exam_countdown' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.announcements.index', [
                'exam_session_id' => $examSession->id,
            ]));

        $this->assertDatabaseHas('text_announcements', [
            'id' => $announcement->id,
            'font_size' => 62,
            'display_order' => 2,
        ]);
    }

    public function test_display_api_returns_multiple_active_text_announcements_in_display_order(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.announcements.index', [
                'exam_session_id' => $examSession->id,
            ]))
            ->assertOk();

        $scene = Scene::query()
            ->where('exam_session_id', $examSession->id)
            ->where('code', 'text-announcement')
            ->firstOrFail();

        DisplayState::query()
            ->where('exam_session_id', $examSession->id)
            ->update(['current_scene_id' => $scene->id]);

        TextAnnouncement::query()->create([
            'exam_session_id' => $examSession->id,
            'title' => 'Second Notice',
            'body' => 'Course 99213 may use calculator.',
            'level' => 'notice',
            'font_size' => 52,
            'text_align' => 'center',
            'display_order' => 20,
            'is_active' => true,
            'show_on_exam_countdown' => false,
            'show_on_submission_countdown' => true,
            'created_by' => $admin->id,
        ]);

        TextAnnouncement::query()->create([
            'exam_session_id' => $examSession->id,
            'title' => 'First Notice',
            'body' => 'Course 99514 may use calculator.',
            'level' => 'warning',
            'font_size' => 60,
            'text_align' => 'center',
            'display_order' => 10,
            'is_active' => true,
            'show_on_exam_countdown' => true,
            'show_on_submission_countdown' => false,
            'created_by' => $admin->id,
        ]);

        $this->getJson(route('api.display.current', [
            'exam_session_id' => $examSession->id,
        ]))
            ->assertOk()
            ->assertJsonPath('announcement.announcements.0.title', 'First Notice')
            ->assertJsonPath('announcement.announcements.0.font_size', 60)
            ->assertJsonPath('announcement.announcements.1.title', 'Second Notice')
            ->assertJsonPath('exam_countdown_messages.0.title', 'First Notice')
            ->assertJsonPath('submission_countdown_messages.0.title', 'Second Notice')
            ->assertJsonCount(1, 'exam_countdown_messages')
            ->assertJsonCount(1, 'submission_countdown_messages')
            ->assertJsonCount(2, 'announcement.announcements');
    }
}
