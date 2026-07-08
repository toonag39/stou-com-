<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_admin_can_view_activity_logs(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $operator = User::factory()->managementAdmin()->create([
            'name' => 'Exam Operator',
            'username' => 'exam_operator',
        ]);

        ActivityLog::query()->create([
            'user_id' => $operator->id,
            'role_context' => 'management_admin',
            'action' => 'exam_sessions.create',
            'module' => 'exam_sessions',
            'target_type' => 'exam_session',
            'target_id' => 10,
            'new_values_json' => [
                'display_title' => 'Online Exam Round',
            ],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Feature Test',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee('ประวัติการใช้งาน')
            ->assertSee('Exam Operator')
            ->assertSee('exam_sessions.create')
            ->assertSee('exam_sessions')
            ->assertSee('Online Exam Round');
    }

    public function test_system_admin_can_filter_activity_logs_by_module(): void
    {
        $admin = User::factory()->systemAdmin()->create();

        ActivityLog::query()->create([
            'action' => 'exam_sessions.create',
            'module' => 'exam_sessions',
            'new_values_json' => ['display_title' => 'Visible Exam'],
            'created_at' => now(),
        ]);

        ActivityLog::query()->create([
            'action' => 'problem.reported',
            'module' => 'problem_reporting',
            'new_values_json' => ['description' => 'Hidden Problem'],
            'created_at' => now()->subMinute(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index', [
                'module' => 'exam_sessions',
            ]))
            ->assertOk()
            ->assertSee('Visible Exam')
            ->assertDontSee('Hidden Problem');
    }

    public function test_system_admin_can_filter_activity_logs_by_user_and_reset_filters(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $operator = User::factory()->managementAdmin()->create([
            'name' => 'Visible Operator',
            'username' => 'visible_operator',
        ]);
        $otherUser = User::factory()->executive()->create([
            'name' => 'Hidden Executive',
            'username' => 'hidden_executive',
        ]);

        ActivityLog::query()->create([
            'user_id' => $operator->id,
            'role_context' => 'management_admin',
            'action' => 'exam_sessions.create',
            'module' => 'exam_management',
            'new_values_json' => ['display_title' => 'Visible User Activity'],
            'created_at' => now(),
        ]);

        ActivityLog::query()->create([
            'user_id' => $otherUser->id,
            'role_context' => 'executive',
            'action' => 'dashboard.view',
            'module' => 'dashboard',
            'new_values_json' => ['display_title' => 'Hidden User Activity'],
            'created_at' => now()->subMinute(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index', [
                'user_id' => $operator->id,
            ]))
            ->assertOk()
            ->assertSee('ผู้ใช้')
            ->assertSee('รีเซตการกรอง')
            ->assertSee('Visible Operator')
            ->assertSee('Visible User Activity')
            ->assertDontSee('Hidden User Activity');

        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee('Visible User Activity')
            ->assertSee('Hidden User Activity');
    }

    public function test_system_admin_can_group_and_filter_activity_logs_by_exam_session(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $firstExam = ExamSession::factory()->create([
            'display_title' => 'รอบสอบเช้า',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $secondExam = ExamSession::factory()->create([
            'display_title' => 'รอบสอบบ่าย',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        ActivityLog::query()->create([
            'exam_session_id' => $firstExam->id,
            'action' => 'exam_sessions.update',
            'module' => 'exam_management',
            'new_values_json' => ['display_title' => 'Visible Morning'],
            'created_at' => now(),
        ]);
        ActivityLog::query()->create([
            'exam_session_id' => $secondExam->id,
            'action' => 'exam_sessions.update',
            'module' => 'exam_management',
            'new_values_json' => ['display_title' => 'Hidden Afternoon'],
            'created_at' => now()->subMinute(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index', [
                'exam_session_id' => $firstExam->id,
            ]))
            ->assertOk()
            ->assertSee('รอบสอบเช้า')
            ->assertSee('Visible Morning')
            ->assertDontSee('Hidden Afternoon');
    }

    public function test_management_admin_cannot_view_activity_logs(): void
    {
        $user = User::factory()->managementAdmin()->create();

        $this->actingAs($user)
            ->get(route('admin.activity-logs.index'))
            ->assertForbidden();
    }
}
