<?php

namespace App\Http\Controllers\Viewer;

use App\Enums\ExamSessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Viewer\ViewerLoginRequest;
use App\Models\ExamSession;
use App\Services\ViewerSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ViewerAuthController extends Controller
{
    public function __construct(
        private readonly ViewerSessionService $viewerSessionService,
    ) {}

    public function create(): View|RedirectResponse
    {
        if (session()->has('viewer_session_token')) {
            return redirect()->route('viewer.dashboard');
        }

        $examSessions = ExamSession::query()
            ->whereIn('status', [
                ExamSessionStatus::ACTIVE,
                ExamSessionStatus::RESUMED,
                ExamSessionStatus::PAUSED,
                ExamSessionStatus::NOT_STARTED,
                ExamSessionStatus::DRAFT,
            ])
            ->orderByDesc('exam_date')
            ->orderByDesc('start_time')
            ->get();

        return view('viewer.login', [
            'examSessions' => $examSessions,
        ]);
    }

    public function store(ViewerLoginRequest $request): RedirectResponse
    {
        $examSession = ExamSession::query()->findOrFail($request->integer('exam_session_id'));

        $result = $this->viewerSessionService->login(
            examSession: $examSession,
            workstationName: $request->string('workstation_name')->toString(),
            password: $request->string('viewer_password')->toString(),
            request: $request,
        );

        session([
            'viewer_session_id' => $result['viewer_session']->id,
            'viewer_session_token' => $result['plain_token'],
        ]);

        return redirect()
            ->route('viewer.dashboard')
            ->with('success', 'เข้าสู่ระบบ Viewer เรียบร้อยแล้ว');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $viewerSession = $this->viewerSessionService
            ->findByPlainToken($request->session()->get('viewer_session_token'));

        if ($viewerSession !== null) {
            $this->viewerSessionService->logout($viewerSession, $request);
        }

        $request->session()->forget([
            'viewer_session_id',
            'viewer_session_token',
        ]);

        return redirect()
            ->route('viewer.login')
            ->with('success', 'ออกจาก Viewer Portal แล้ว');
    }
}
