<?php

namespace Tests\Feature\Display;

use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresentationDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_presentation_display_is_publicly_accessible(): void
    {
        $this->get(route('display.presentation'))
            ->assertOk()
            ->assertSee('Presentation Display')
            ->assertSee('presentation-display')
            ->assertSee('/api/display/current', false);
    }

    public function test_presentation_display_can_target_exam_session_feed(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->get(route('display.presentation', ['exam_session_id' => $examSession->id]))
            ->assertOk()
            ->assertSee("exam_session_id={$examSession->id}", false);
    }

    public function test_control_center_links_to_selected_exam_session_display(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.control-center', ['exam_session_id' => $examSession->id]))
            ->assertOk()
            ->assertSee(route('display.presentation', ['exam_session_id' => $examSession->id]), false)
            ->assertSee('เปิด Display รอบนี้');
    }
}
