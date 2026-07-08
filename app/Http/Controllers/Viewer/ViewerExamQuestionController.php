<?php

namespace App\Http\Controllers\Viewer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Viewer\StoreExamQuestionRequest;
use App\Services\ExamQuestionService;
use App\Services\ViewerSessionService;
use Illuminate\Http\RedirectResponse;

class ViewerExamQuestionController extends Controller
{
    public function __construct(
        private readonly ViewerSessionService $viewerSessionService,
        private readonly ExamQuestionService $examQuestionService,
    ) {}

    public function store(StoreExamQuestionRequest $request): RedirectResponse
    {
        $viewerSession = $this->viewerSessionService
            ->findByPlainToken($request->session()->get('viewer_session_token'));

        if ($viewerSession === null) {
            return redirect()->route('viewer.login');
        }

        $this->examQuestionService->create(
            viewerSession: $viewerSession,
            data: $request->validated(),
            request: $request,
        );

        return redirect()
            ->route('viewer.dashboard')
            ->with('success', 'ส่งคำถามเรียบร้อยแล้ว');
    }
}
