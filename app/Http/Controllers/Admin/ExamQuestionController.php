<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExamQuestionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AnswerExamQuestionRequest;
use App\Models\ExamQuestion;
use App\Models\ExamSession;
use App\Services\ExamQuestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamQuestionController extends Controller
{
    public function __construct(
        private readonly ExamQuestionService $examQuestionService,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $examSessionId = $request->integer('exam_session_id') ?: null;

        $questions = ExamQuestion::query()
            ->with(['examSession', 'viewerSession', 'answerer'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($examSessionId !== null, fn ($query) => $query->where('exam_session_id', $examSessionId))
            ->latest('asked_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.exam-questions.index', [
            'questions' => $questions,
            'statuses' => ExamQuestionStatus::cases(),
            'examSessions' => ExamSession::query()
                ->latest('exam_date')
                ->latest('start_time')
                ->get(['id', 'display_title']),
            'filters' => [
                'status' => $status,
                'exam_session_id' => $examSessionId,
            ],
        ]);
    }

    public function answer(
        AnswerExamQuestionRequest $request,
        ExamQuestion $examQuestion,
    ): RedirectResponse {
        $this->examQuestionService->answer(
            question: $examQuestion,
            data: $request->validated(),
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.exam-questions.index', $request->only(['status', 'exam_session_id']))
            ->with('success', 'บันทึกคำตอบเรียบร้อยแล้ว');
    }
}
