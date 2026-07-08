<?php

namespace Tests\Feature;

use App\Enums\ExamSessionStatus;
use App\Enums\ProblemReportStatus;
use App\Enums\ProblemUrgency;
use App\Models\ExamSession;
use App\Models\ProblemReport;
use App\Models\User;
use App\Models\ViewerSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProblemReportingTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_can_report_problem(): void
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

        $this->post(route('viewer.problems.store'), [
            'problem_type' => 'technical',
            'urgency' => ProblemUrgency::HIGH->value,
            'description' => 'ไม่สามารถได้ยินเสียงประกาศ',
        ])
            ->assertRedirect(route('viewer.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('problem_reports', [
            'exam_session_id' => $examSession->id,
            'reporter_workstation' => 'สถานี A1',
            'problem_type' => 'technical',
            'urgency' => ProblemUrgency::HIGH->value,
            'status' => ProblemReportStatus::NEW->value,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'problem.reported',
            'module' => 'problem_reporting',
        ]);
    }

    public function test_admin_can_view_and_update_problem_status(): void
    {
        $admin = User::factory()->managementAdmin()->create();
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
        $problemReport = ProblemReport::query()->create([
            'exam_session_id' => $examSession->id,
            'viewer_session_id' => $viewerSession->id,
            'reporter_workstation' => 'สถานี A1',
            'problem_type' => 'technical',
            'urgency' => ProblemUrgency::CRITICAL,
            'description' => 'เครื่องค้าง',
            'status' => ProblemReportStatus::NEW,
            'received_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.problem-reports.index'))
            ->assertOk()
            ->assertSee('ปัญหาและเหตุการณ์')
            ->assertSee('เครื่องค้าง');

        $this->actingAs($admin)
            ->patch(route('admin.problem-reports.update', $problemReport), [
                'status' => ProblemReportStatus::RESOLVED->value,
                'resolution_note' => 'รีสตาร์ตเครื่องแล้ว',
            ])
            ->assertRedirect(route('admin.problem-reports.index'))
            ->assertSessionHas('success');

        $problemReport->refresh();

        $this->assertSame(ProblemReportStatus::RESOLVED, $problemReport->status);
        $this->assertSame('รีสตาร์ตเครื่องแล้ว', $problemReport->resolution_note);
        $this->assertNotNull($problemReport->resolved_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'problem.status_changed',
            'module' => 'problem_reporting',
        ]);
    }
}
