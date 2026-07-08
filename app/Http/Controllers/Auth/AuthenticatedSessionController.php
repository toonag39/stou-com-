<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * แสดงหน้าเข้าสู่ระบบ
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * ตรวจสอบและเข้าสู่ระบบ
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticate();

        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $this->auditLogService->record(
            action: 'auth.login',
            module: 'authentication',
            target: $user,
            newValues: [
                'username' => $user->username,
                'login_at' => now()->toIso8601String(),
            ],
            request: $request,
        );

        return redirect()
            ->intended(route('dashboard'))
            ->with('success', 'เข้าสู่ระบบสำเร็จ');
    }

    /**
     * ออกจากระบบ
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $this->auditLogService->record(
                action: 'auth.logout',
                module: 'authentication',
                target: $user,
                newValues: [
                    'logout_at' => now()->toIso8601String(),
                ],
                request: $request,
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'ออกจากระบบเรียบร้อยแล้ว');
    }
}
