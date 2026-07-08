<?php

namespace App\Http\Controllers\Viewer;

use App\Http\Controllers\Controller;
use App\Services\ViewerSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ViewerDutyController extends Controller
{
    public function __construct(
        private readonly ViewerSessionService $viewerSessionService,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $viewerSession = $this->viewerSessionService
            ->findByPlainToken($request->session()->get('viewer_session_token'));

        if ($viewerSession === null) {
            return redirect()->route('viewer.login');
        }

        $this->viewerSessionService->enterDuty($viewerSession, $request);

        return redirect()
            ->route('viewer.dashboard')
            ->with('success', 'เข้าประจำสถานีเรียบร้อยแล้ว ระบบเสียงพร้อมใช้งาน');
    }
}
