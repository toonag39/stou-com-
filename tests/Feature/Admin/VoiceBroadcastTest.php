<?php

namespace Tests\Feature\Admin;

use App\Enums\ExamSessionStatus;
use App\Models\AppSetting;
use App\Models\ExamSession;
use App\Models\User;
use App\Models\ViewerSession;
use App\Models\VoiceBroadcast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VoiceBroadcastTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_admin_can_create_and_publish_voice_broadcast(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.voice-broadcasts.store'), [
                'exam_session_id' => $examSession->id,
                'message_text' => 'Please check your microphone.',
                'level' => 'notice',
            ])
            ->assertRedirect(route('admin.voice-broadcasts.index', [
                'exam_session_id' => $examSession->id,
            ]))
            ->assertSessionHas('success');

        $voiceBroadcast = VoiceBroadcast::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.voice-broadcasts.publish', $voiceBroadcast))
            ->assertRedirect(route('admin.voice-broadcasts.index', [
                'exam_session_id' => $examSession->id,
            ]));

        $this->assertSame('published', $voiceBroadcast->refresh()->status);
        $this->assertNotNull($voiceBroadcast->published_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'voice_broadcast.publish',
            'module' => 'voice_broadcast',
        ]);
    }

    public function test_management_admin_can_upload_audio_voice_broadcast(): void
    {
        Storage::fake('public');

        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.voice-broadcasts.store'), [
                'exam_session_id' => $examSession->id,
                'message_text' => 'เสียงประกาศจากไฟล์',
                'audio' => UploadedFile::fake()->create('announcement.mp3', 512, 'audio/mpeg'),
                'level' => 'warning',
            ])
            ->assertRedirect(route('admin.voice-broadcasts.index', [
                'exam_session_id' => $examSession->id,
            ]))
            ->assertSessionHas('success');

        $voiceBroadcast = VoiceBroadcast::query()->firstOrFail();

        $this->assertSame('เสียงประกาศจากไฟล์', $voiceBroadcast->message_text);
        $this->assertNotNull($voiceBroadcast->audio_path);
        Storage::disk('public')->assertExists($voiceBroadcast->audio_path);

        $this->actingAs($admin)
            ->post(route('admin.voice-broadcasts.publish', $voiceBroadcast))
            ->assertRedirect(route('admin.voice-broadcasts.index', [
                'exam_session_id' => $examSession->id,
            ]));

        $this->getJson(route('api.display.current', [
            'exam_session_id' => $examSession->id,
            ]))
            ->assertOk()
            ->assertJsonPath('voice_broadcast.id', $voiceBroadcast->id)
            ->assertJsonPath('voice_broadcast.audio_url', '/storage/'.$voiceBroadcast->audio_path);
    }

    public function test_viewer_current_returns_voice_broadcast_and_records_playback(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'status' => ExamSessionStatus::ACTIVE,
            'viewer_shared_password_hash' => Hash::make('ViewerPass123'),
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $plainToken = 'viewer-token';
        $viewerSession = ViewerSession::query()->create([
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'Station A1',
            'session_token_hash' => hash('sha256', $plainToken),
            'status' => 'ready',
            'audio_enabled' => true,
            'last_seen_at' => now(),
        ]);

        $voiceBroadcast = VoiceBroadcast::query()->create([
            'exam_session_id' => $examSession->id,
            'message_text' => 'Please check your speaker.',
            'level' => 'warning',
            'status' => 'published',
            'published_at' => now(),
            'created_by' => $admin->id,
        ]);
        AppSetting::query()->create([
            'key' => 'voice_speech_rate',
            'value' => '1.1',
            'type' => 'decimal',
            'group' => 'voice',
            'label' => 'Speech Rate',
        ]);
        AppSetting::query()->create([
            'key' => 'voice_speech_pitch',
            'value' => '0.9',
            'type' => 'decimal',
            'group' => 'voice',
            'label' => 'Speech Pitch',
        ]);

        $this->withToken($plainToken)
            ->getJson(route('api.viewer.current'))
            ->assertOk()
            ->assertJsonPath('voice_broadcast.id', $voiceBroadcast->id)
            ->assertJsonPath('voice_broadcast.message_text', 'Please check your speaker.')
            ->assertJsonPath('voice_broadcast.level', 'warning')
            ->assertJsonPath('voice_broadcast.speech_rate', 1.1)
            ->assertJsonPath('voice_broadcast.speech_pitch', 0.9);

        $this->withToken($plainToken)
            ->postJson(route('api.voice-broadcasts.playback', $voiceBroadcast), [
                'playback_status' => 'played',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertDatabaseHas('voice_playback_logs', [
            'voice_broadcast_id' => $voiceBroadcast->id,
            'viewer_session_id' => $viewerSession->id,
            'playback_status' => 'played',
        ]);
    }
}
