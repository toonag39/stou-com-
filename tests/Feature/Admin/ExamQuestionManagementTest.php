<?php

namespace Tests\Feature\Admin;

use App\Enums\ExamQuestionStatus;
use App\Enums\ExamSessionStatus;
use App\Models\ExamQuestion;
use App\Models\ExamSession;
use App\Models\User;
use App\Models\ViewerSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExamQuestionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_can_submit_exam_question(): void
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

        $this->post(route('viewer.questions.store'), [
            'subject_code' => '10131',
            'question_type' => 'exam_content',
            'question_text' => 'ผู้เข้าสอบถามเรื่องข้อสอบข้อ 3',
        ])
            ->assertRedirect(route('viewer.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('exam_questions', [
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานี A1',
            'subject_code' => '10131',
            'question_type' => 'exam_content',
            'question_text' => 'ผู้เข้าสอบถามเรื่องข้อสอบข้อ 3',
            'status' => ExamQuestionStatus::NEW->value,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'exam_question.create',
            'module' => 'exam_questions',
        ]);
    }

    public function test_question_committee_can_view_and_answer_questions(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $committee = User::factory()->questionCommittee()->create();
        $examSession = ExamSession::factory()->active()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $viewerSession = ViewerSession::query()->create([
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'สถานี A1',
            'session_token_hash' => hash('sha256', 'token'),
            'status' => 'ready',
            'audio_enabled' => true,
            'last_seen_at' => now(),
        ]);
        $question = ExamQuestion::query()->create([
            'exam_session_id' => $examSession->id,
            'viewer_session_id' => $viewerSession->id,
            'workstation_name' => 'สถานี A1',
            'subject_code' => '10131',
            'question_type' => 'exam_process',
            'question_text' => 'ขออนุญาตเปลี่ยนเครื่องสอบได้หรือไม่',
            'status' => ExamQuestionStatus::NEW,
            'asked_at' => now(),
        ]);

        $this->actingAs($committee)
            ->get(route('admin.exam-questions.index'))
            ->assertOk()
            ->assertSee('คำถามผู้เข้าสอบ')
            ->assertSee('ขออนุญาตเปลี่ยนเครื่องสอบได้หรือไม่');

        $this->actingAs($committee)
            ->patch(route('admin.exam-questions.answer', $question), [
                'answer_text' => 'ให้ดำเนินการตามระเบียบสนามสอบและบันทึกเหตุการณ์ไว้',
            ])
            ->assertRedirect(route('admin.exam-questions.index'))
            ->assertSessionHas('success');

        $question->refresh();

        $this->assertSame(ExamQuestionStatus::ANSWERED, $question->status);
        $this->assertSame($committee->id, $question->answered_by);
        $this->assertSame(
            'ให้ดำเนินการตามระเบียบสนามสอบและบันทึกเหตุการณ์ไว้',
            $question->answer_text,
        );
        $this->assertNotNull($question->answered_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $committee->id,
            'action' => 'exam_question.answer',
            'module' => 'exam_questions',
        ]);
    }

    public function test_executive_cannot_access_exam_question_management(): void
    {
        $executive = User::factory()->executive()->create();

        $this->actingAs($executive)
            ->get(route('admin.exam-questions.index'))
            ->assertForbidden();
    }
}
