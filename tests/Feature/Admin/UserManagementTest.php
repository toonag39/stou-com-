<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_admin_can_view_user_management(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        User::factory()->executive()->create([
            'name' => 'ผู้บริหารทดสอบ',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.users.index'));

        $response
            ->assertOk()
            ->assertSee('ผู้ใช้งานและสิทธิ์')
            ->assertSee('ผู้บริหารทดสอบ');
    }

    public function test_non_system_admin_cannot_view_user_management(): void
    {
        $user = User::factory()->managementAdmin()->create();

        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_role_permissions_cover_all_admin_roles(): void
    {
        $systemAdmin = User::factory()->systemAdmin()->create();
        $managementAdmin = User::factory()->managementAdmin()->create();
        $questionCommittee = User::factory()->questionCommittee()->create();
        $executive = User::factory()->executive()->create();

        $this->actingAs($systemAdmin)
            ->get(route('admin.users.index'))
            ->assertOk();
        $this->actingAs($systemAdmin)
            ->get(route('system.settings'))
            ->assertOk();
        $this->actingAs($systemAdmin)
            ->get(route('admin.activity-logs.index'))
            ->assertOk();

        $this->actingAs($managementAdmin)
            ->get(route('admin.control-center'))
            ->assertOk();
        $this->actingAs($managementAdmin)
            ->get(route('admin.exam-sessions.index'))
            ->assertOk();
        $this->actingAs($managementAdmin)
            ->get(route('admin.announcements.index'))
            ->assertOk();
        $this->actingAs($managementAdmin)
            ->get(route('admin.problem-reports.index'))
            ->assertOk();
        $this->actingAs($managementAdmin)
            ->get(route('admin.exam-questions.index'))
            ->assertOk();
        $this->actingAs($managementAdmin)
            ->get(route('admin.users.index'))
            ->assertForbidden();
        $this->actingAs($managementAdmin)
            ->get(route('system.settings'))
            ->assertForbidden();
        $this->actingAs($managementAdmin)
            ->get(route('admin.activity-logs.index'))
            ->assertForbidden();

        $this->actingAs($questionCommittee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('ภาพรวมกรรมการตอบคำถาม');
        $this->actingAs($questionCommittee)
            ->get(route('admin.exam-questions.index'))
            ->assertOk();
        $this->actingAs($questionCommittee)
            ->get(route('admin.control-center'))
            ->assertForbidden();
        $this->actingAs($questionCommittee)
            ->get(route('admin.problem-reports.index'))
            ->assertForbidden();
        $this->actingAs($questionCommittee)
            ->get(route('admin.users.index'))
            ->assertForbidden();
        $this->actingAs($questionCommittee)
            ->get(route('system.settings'))
            ->assertForbidden();

        $this->actingAs($executive)
            ->get(route('dashboard'))
            ->assertOk();
        $this->actingAs($executive)
            ->get(route('admin.exam-questions.index'))
            ->assertForbidden();
        $this->actingAs($executive)
            ->get(route('admin.control-center'))
            ->assertForbidden();
        $this->actingAs($executive)
            ->get(route('admin.problem-reports.index'))
            ->assertForbidden();
        $this->actingAs($executive)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_role_labels_match_five_user_groups(): void
    {
        $this->assertSame('แอดมิน', UserRole::SYSTEM_ADMIN->label());
        $this->assertSame('ผู้จัดการสอบ', UserRole::MANAGEMENT_ADMIN->label());
        $this->assertSame('กรรมการตอบคำถาม', UserRole::QUESTION_COMMITTEE->label());
        $this->assertSame('ผู้บริหาร', UserRole::EXECUTIVE->label());
    }

    public function test_system_admin_can_create_user_and_audit_log(): void
    {
        $admin = User::factory()->systemAdmin()->create();

        $response = $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'เจ้าหน้าที่สนามสอบ',
                'username' => 'exam_operator',
                'email' => 'exam.operator@example.test',
                'role' => UserRole::MANAGEMENT_ADMIN->value,
                'password' => 'StrongPass123',
                'password_confirmation' => 'StrongPass123',
                'is_active' => '1',
            ]);

        $response
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $user = User::query()
            ->where('username', 'exam_operator')
            ->firstOrFail();

        $this->assertTrue(Hash::check('StrongPass123', $user->password));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'users.create',
            'module' => 'user_management',
            'target_type' => $user->getMorphClass(),
            'target_id' => $user->id,
        ]);
    }

    public function test_system_admin_can_create_question_committee_user(): void
    {
        $admin = User::factory()->systemAdmin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'กรรมการตอบคำถาม',
                'username' => 'question_committee',
                'email' => 'question.committee@example.test',
                'role' => UserRole::QUESTION_COMMITTEE->value,
                'password' => 'StrongPass123',
                'password_confirmation' => 'StrongPass123',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'username' => 'question_committee',
            'role' => UserRole::QUESTION_COMMITTEE->value,
        ]);
    }

    public function test_system_admin_can_update_user_without_changing_password(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $managedUser = User::factory()->executive()->create([
            'password' => Hash::make('OriginalPass123'),
        ]);

        $response = $this->actingAs($admin)
            ->put(route('admin.users.update', $managedUser), [
                'name' => 'ผู้บริหารแก้ไขแล้ว',
                'username' => $managedUser->username,
                'email' => $managedUser->email,
                'role' => UserRole::EXECUTIVE->value,
                'password' => null,
                'password_confirmation' => null,
                'is_active' => '1',
            ]);

        $response
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $managedUser->refresh();

        $this->assertSame('ผู้บริหารแก้ไขแล้ว', $managedUser->name);
        $this->assertTrue(Hash::check('OriginalPass123', $managedUser->password));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'users.update',
            'module' => 'user_management',
            'target_type' => $managedUser->getMorphClass(),
            'target_id' => $managedUser->id,
        ]);
    }

    public function test_system_admin_cannot_deactivate_self(): void
    {
        $admin = User::factory()->systemAdmin()->create();

        $response = $this->actingAs($admin)
            ->patch(route('admin.users.toggle', $admin));

        $response->assertSessionHasErrors('user');
        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_system_admin_cannot_remove_own_system_admin_access(): void
    {
        $admin = User::factory()->systemAdmin()->create();

        $response = $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'role' => UserRole::MANAGEMENT_ADMIN->value,
                'password' => null,
                'password_confirmation' => null,
                'is_active' => '1',
            ]);

        $response->assertSessionHasErrors('user');
        $this->assertTrue($admin->refresh()->hasRole(UserRole::SYSTEM_ADMIN));
    }

    public function test_system_admin_can_toggle_another_user_status(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $managedUser = User::factory()->managementAdmin()->create();

        $response = $this->actingAs($admin)
            ->patch(route('admin.users.toggle', $managedUser));

        $response->assertSessionHas('success');
        $this->assertFalse($managedUser->refresh()->is_active);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'users.deactivate',
            'module' => 'user_management',
            'target_type' => $managedUser->getMorphClass(),
            'target_id' => $managedUser->id,
        ]);
    }
}
