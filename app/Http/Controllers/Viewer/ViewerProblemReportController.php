<?php

namespace App\Http\Controllers\Viewer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Viewer\StoreProblemReportRequest;
use App\Services\ProblemReportService;
use App\Services\ViewerSessionService;
use Illuminate\Http\RedirectResponse;

class ViewerProblemReportController extends Controller
{
    public function __construct(
        private readonly ViewerSessionService $viewerSessionService,
        private readonly ProblemReportService $problemReportService,
    ) {}

    public function store(StoreProblemReportRequest $request): RedirectResponse
    {
        $viewerSession = $this->viewerSessionService
            ->findByPlainToken($request->session()->get('viewer_session_token'));

        if ($viewerSession === null) {
            return redirect()->route('viewer.login');
        }

        $this->problemReportService->report(
            viewerSession: $viewerSession,
            data: $request->validated(),
            request: $request,
        );

        return redirect()
            ->route('viewer.dashboard')
            ->with('success', 'ส่งรายงานปัญหาเรียบร้อยแล้ว');
    }
}
