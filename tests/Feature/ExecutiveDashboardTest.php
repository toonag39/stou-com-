<?php

namespace Tests\Feature;

use App\Enums\ProblemReportStatus;
use App\Enums\ProblemUrgency;
use App\Enums\ViewerSessionStatus;
use App\Models\ExamSession;
use App\Models\ProblemReport;
use App\Models\User;
use App\Models\ViewerSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExecutiveDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_executive_can_view_current_exam_and_problem_summary(): void
    {
        $admin = User::factory()->managementAdmin()->create();
        $executive = User::factory()->executive()->create();
        $examSession = ExamSession::factory()->active()->create([
            'display_title' => 'Online Exam Morning Round',
            'exam_type' => 'Final Exam',
            'semester' => 'First Semester',
            'academic_year' => '2569',
            'round_name' => 'Morning',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        ViewerSession::query()->create([
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'Station A1',
            'session_token_hash' => hash('sha256', 'token-a1'),
            'status' => ViewerSessionStatus::READY,
            'audio_enabled' => true,
            'last_seen_at' => now(),
        ]);

        ViewerSession::query()->create([
            'exam_session_id' => $examSession->id,
            'workstation_name' => 'Station A2',
            'session_token_hash' => hash('sha256', 'token-a2'),
            'status' => ViewerSessionStatus::OFFLINE,
            'audio_enabled' => false,
            'last_seen_at' => now()->subMinutes(10),
        ]);

        ProblemReport::query()->create([
            'exam_session_id' => $examSession->id,
            'reporter_workstation' => 'Station A1',
            'problem_type' => 'audio',
            'urgency' => ProblemUrgency::CRITICAL,
            'description' => 'Speaker has no sound',
            'status' => ProblemReportStatus::NEW,
            'received_at' => now(),
        ]);

        ProblemReport::query()->create([
            'exam_session_id' => $examSession->id,
            'reporter_workstation' => 'Station A2',
            'problem_type' => 'network',
            'urgency' => ProblemUrgency::MEDIUM,
            'description' => 'Network is unstable',
            'status' => ProblemReportStatus::RESOLVED,
            'received_at' => now()->subMinute(),
            'resolved_at' => now(),
        ]);

        $this->actingAs($executive)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Online Exam Morning Round')
            ->assertSee('Station A1')
            ->assertSee('Speaker has no sound')
            ->assertSee('Network is unstable')
            ->assertSee('Final Exam')
            ->assertSee('First Semester')
            ->assertSee('2569')
            ->assertSee('Morning');
    }

    public function test_executive_cannot_manage_problem_reports(): void
    {
        $executive = User::factory()->executive()->create();

        $this->actingAs($executive)
            ->get(route('admin.problem-reports.index'))
            ->assertForbidden();
    }
}
