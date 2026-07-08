<?php

namespace Tests\Feature\Admin;

use App\Enums\DisplayMode;
use App\Models\DisplayState;
use App\Models\ExamSession;
use App\Models\Scene;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoPlaylistTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_admin_can_create_activate_and_rotate_auto_playlist(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.auto-playlists.index', [
                'exam_session_id' => $examSession->id,
            ]))
            ->assertOk();

        $firstScene = Scene::query()
            ->where('exam_session_id', $examSession->id)
            ->where('code', 'exam-information')
            ->firstOrFail();
        $secondScene = Scene::query()
            ->where('exam_session_id', $examSession->id)
            ->where('code', 'exam-countdown')
            ->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.auto-playlists.store'), [
                'exam_session_id' => $examSession->id,
                'name' => 'Main Loop',
                'items' => [
                    [
                        'scene_id' => $firstScene->id,
                        'duration_seconds' => 10,
                    ],
                    [
                        'scene_id' => $secondScene->id,
                        'duration_seconds' => 10,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.auto-playlists.index', [
                'exam_session_id' => $examSession->id,
            ]));

        $playlist = $examSession->autoPlaylists()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.auto-playlists.activate', $playlist))
            ->assertRedirect(route('admin.auto-playlists.index', [
                'exam_session_id' => $examSession->id,
            ]));

        $displayState = DisplayState::query()
            ->where('exam_session_id', $examSession->id)
            ->firstOrFail();

        $this->assertSame(DisplayMode::AUTO_PLAYLIST, $displayState->mode);
        $this->assertSame($playlist->id, $displayState->auto_playlist_id);

        $this->getJson(route('api.display.current', [
            'exam_session_id' => $examSession->id,
        ]))
            ->assertOk()
            ->assertJsonPath('display_state.mode.value', 'auto_playlist')
            ->assertJsonPath('current_scene.code', 'exam-information');

        $displayState->forceFill([
            'updated_at' => now()->subSeconds(11),
        ])->save();

        $this->getJson(route('api.display.current', [
            'exam_session_id' => $examSession->id,
        ]))
            ->assertOk()
            ->assertJsonPath('current_scene.code', 'exam-countdown');
    }
}
