<?php

namespace Tests\Feature\Admin;

use App\Enums\ProblemReportStatus;
use App\Enums\ProblemUrgency;
use App\Enums\ViewerSessionStatus;
use App\Models\ExamSession;
use App\Models\ProblemReport;
use App\Models\User;
use App\Models\ViewerSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_admin_can_view_operational_dashboard_with_live_data(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $examSession = ExamSession::factory()->active()->create([
            'display_title' => 'Online Exam Command Center',
            'exam_type' => 'Final Exam',
            'round_name' => 'Morning',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        ViewerSession::query()->create([
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'Station B1',
            'session_token_hash' => hash('sha256', 'station-b1'),
            'status' => ViewerSessionStatus::READY,
            'audio_enabled' => true,
            'last_seen_at' => now(),
        ]);

        ProblemReport::query()->create([
            'exam_session_id' => $examSession->id,
            'reporter_workstation' => 'Station B1',
            'problem_type' => 'network',
            'urgency' => ProblemUrgency::CRITICAL,
            'description' => 'Network dropped during check-in',
            'status' => ProblemReportStatus::NEW,
            'received_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Online Exam Command Center')
            ->assertSee('Final Exam')
            ->assertSee('Morning')
            ->assertSee('Station B1')
            ->assertSee('Network dropped during check-in')
            ->assertSee(route('admin.control-center'), false)
            ->assertSee(route('admin.exam-sessions.index'), false)
            ->assertDontSee(route('admin.users.index'), false);
    }
}
