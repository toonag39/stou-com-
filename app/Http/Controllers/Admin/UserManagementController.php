<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = $request->boolean('is_active');

        $user = User::query()->create($validated);

        $this->auditLogService->record(
            action: 'users.create',
            module: 'user_management',
            target: $user,
            newValues: $this->auditPayload($user),
            request: $request,
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'เพิ่มผู้ใช้งานเรียบร้อยแล้ว');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'managedUser' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        if (
            $request->user()->is($user)
            && (
                $request->input('role') !== UserRole::SYSTEM_ADMIN->value
                || ! $request->boolean('is_active')
            )
        ) {
            return back()
                ->withInput()
                ->withErrors([
                    'user' => 'ไม่สามารถเปลี่ยนบทบาทหรือระงับบัญชีที่กำลังใช้งานอยู่ได้',
                ]);
        }

        $oldValues = $this->auditPayload($user);
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active');

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        } else {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        $this->auditLogService->record(
            action: 'users.update',
            module: 'user_management',
            target: $user,
            oldValues: $oldValues,
            newValues: $this->auditPayload($user->refresh()),
            request: $request,
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'บันทึกข้อมูลผู้ใช้งานเรียบร้อยแล้ว');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors([
                'user' => 'ไม่สามารถระงับบัญชีที่กำลังใช้งานอยู่ได้',
            ]);
        }

        $oldValues = $this->auditPayload($user);
        $user->forceFill([
            'is_active' => ! $user->is_active,
        ])->save();

        $this->auditLogService->record(
            action: $user->is_active ? 'users.activate' : 'users.deactivate',
            module: 'user_management',
            target: $user,
            oldValues: $oldValues,
            newValues: $this->auditPayload($user),
            request: $request,
        );

        return back()->with(
            'success',
            $user->is_active
                ? 'เปิดใช้งานบัญชีเรียบร้อยแล้ว'
                : 'ระงับบัญชีเรียบร้อยแล้ว'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role?->value,
            'is_active' => $user->is_active,
        ];
    }
}
