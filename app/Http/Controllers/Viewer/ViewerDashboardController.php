<?php

namespace App\Http\Controllers\Viewer;

use App\Http\Controllers\Controller;
use App\Services\ViewerSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ViewerDashboardController extends Controller
{
    public function __construct(
        private readonly ViewerSessionService $viewerSessionService,
    ) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        $viewerSession = $this->viewerSessionService
            ->findByPlainToken($request->session()->get('viewer_session_token'));

        if ($viewerSession === null) {
            $request->session()->forget([
                'viewer_session_id',
                'viewer_session_token',
            ]);

            return redirect()->route('viewer.login');
        }

        $this->viewerSessionService->touch($viewerSession, $request);

        $viewerSession->load('examSession');

        return view('viewer.dashboard', [
            'viewerSession' => $viewerSession,
            'recentQuestions' => $viewerSession->questions()
                ->with('answerer')
                ->latest('asked_at')
                ->limit(5)
                ->get(),
        ]);
    }
}
