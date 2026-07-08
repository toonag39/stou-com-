<?php

namespace Tests\Feature\Admin;

use App\Models\DisplayState;
use App\Models\ExamSession;
use App\Models\Scene;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContactChannelTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_admin_can_create_contact_channel(): void
    {
        Storage::fake('public');

        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.contact-channels.store'), [
                'exam_session_id' => $examSession->id,
                'type' => 'phone',
                'label' => 'Hotline',
                'value' => '02-000-0000',
                'qr_image' => UploadedFile::fake()->image('hotline.png', 400, 400),
                'display_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.contact-channels.index', [
                'exam_session_id' => $examSession->id,
            ]))
            ->assertSessionHas('success');

        $contactChannel = $examSession->contactChannels()->firstOrFail();
        Storage::disk('public')->assertExists($contactChannel->qr_image_path);

        $this->assertDatabaseHas('contact_channels', [
            'exam_session_id' => $examSession->id,
            'type' => 'phone',
            'label' => 'Hotline',
            'value' => '02-000-0000',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'contact_channel.create',
            'module' => 'contact_channels',
        ]);
    }

    public function test_display_api_returns_contact_channels_for_contact_scene(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.contact-channels.index', [
                'exam_session_id' => $examSession->id,
            ]))
            ->assertOk();

        $scene = Scene::query()
            ->where('exam_session_id', $examSession->id)
            ->where('code', 'contact-channels')
            ->firstOrFail();

        DisplayState::query()
            ->where('exam_session_id', $examSession->id)
            ->update(['current_scene_id' => $scene->id]);

        $examSession->contactChannels()->create([
            'type' => 'line',
            'label' => 'Line Support',
            'value' => '@stou-support',
            'display_order' => 1,
            'is_active' => true,
        ]);

        $this->getJson(route('api.display.current', [
            'exam_session_id' => $examSession->id,
        ]))
            ->assertOk()
            ->assertJsonPath('current_scene.code', 'contact-channels')
            ->assertJsonPath('contact_channels.0.type', 'line')
            ->assertJsonPath('contact_channels.0.label', 'Line Support')
            ->assertJsonPath('contact_channels.0.value', '@stou-support');
    }

    public function test_management_admin_can_update_contact_channel(): void
    {
        Storage::fake('public');

        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $contactChannel = $examSession->contactChannels()->create([
            'type' => 'phone',
            'label' => 'Old Hotline',
            'value' => '02-111-1111',
            'display_order' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.contact-channels.update', $contactChannel), [
                'type' => 'line',
                'label' => 'Line Support',
                'value' => '@stou-help',
                'qr_image' => UploadedFile::fake()->image('line.png', 400, 400),
                'display_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.contact-channels.index', [
                'exam_session_id' => $examSession->id,
            ]))
            ->assertSessionHas('success');

        $contactChannel->refresh();

        $this->assertSame('line', $contactChannel->type);
        $this->assertSame('Line Support', $contactChannel->label);
        $this->assertSame('@stou-help', $contactChannel->value);
        $this->assertSame(1, $contactChannel->display_order);
        Storage::disk('public')->assertExists($contactChannel->qr_image_path);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'contact_channel.update',
            'module' => 'contact_channels',
        ]);
    }
}
