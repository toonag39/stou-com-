<?php

namespace App\Services;

use App\Enums\ViewerSessionStatus;
use App\Models\ExamSession;
use App\Models\ViewerSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ViewerSessionService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @return array{viewer_session: ViewerSession, plain_token: string}
     */
    public function login(
        ExamSession $examSession,
        string $workstationName,
        string $password,
        Request $request,
    ): array {
        if (! Hash::check($password, $examSession->viewer_shared_password_hash ?? '')) {
            throw ValidationException::withMessages([
                'viewer_password' => 'รหัสผ่าน Viewer ไม่ถูกต้อง',
            ]);
        }

        $plainToken = Str::random(64);

        $viewerSession = ViewerSession::query()->create([
            'exam_session_id' => $examSession->id,
            'workstation_name' => trim($workstationName),
            'session_token_hash' => hash('sha256', $plainToken),
            'audio_enabled' => false,
            'last_seen_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => ViewerSessionStatus::ONLINE,
        ]);

        $this->auditLogService->record(
            action: 'viewer.login',
            module: 'viewer_portal',
            target: $viewerSession,
            newValues: [
                'exam_session_id' => $examSession->id,
                'workstation_name' => $viewerSession->workstation_name,
                'status' => $viewerSession->status->value,
            ],
            request: $request,
        );

        return [
            'viewer_session' => $viewerSession,
            'plain_token' => $plainToken,
        ];
    }

    public function enterDuty(ViewerSession $viewerSession, Request $request): ViewerSession
    {
        $viewerSession->forceFill([
            'duty_started_at' => $viewerSession->duty_started_at ?? now(),
            'audio_enabled' => true,
            'last_seen_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => ViewerSessionStatus::READY,
        ])->save();

        $this->auditLogService->record(
            action: 'viewer.ready',
            module: 'viewer_portal',
            target: $viewerSession,
            newValues: [
                'exam_session_id' => $viewerSession->exam_session_id,
                'workstation_name' => $viewerSession->workstation_name,
                'audio_enabled' => $viewerSession->audio_enabled,
                'status' => $viewerSession->status->value,
            ],
            request: $request,
        );

        return $viewerSession;
    }

    public function touch(ViewerSession $viewerSession, Request $request): ViewerSession
    {
        $viewerSession->forceFill([
            'last_seen_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ])->save();

        return $viewerSession;
    }

    public function logout(ViewerSession $viewerSession, Request $request): ViewerSession
    {
        $viewerSession->forceFill([
            'status' => ViewerSessionStatus::OFFLINE,
            'last_seen_at' => now(),
        ])->save();

        $this->auditLogService->record(
            action: 'viewer.logout',
            module: 'viewer_portal',
            target: $viewerSession,
            newValues: [
                'exam_session_id' => $viewerSession->exam_session_id,
                'workstation_name' => $viewerSession->workstation_name,
                'status' => $viewerSession->status->value,
            ],
            request: $request,
        );

        return $viewerSession;
    }

    public function findByPlainToken(?string $plainToken): ?ViewerSession
    {
        if (blank($plainToken)) {
            return null;
        }

        return ViewerSession::query()
            ->with('examSession')
            ->where('session_token_hash', hash('sha256', $plainToken))
            ->first();
    }
}
