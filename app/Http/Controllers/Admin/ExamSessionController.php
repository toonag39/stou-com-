<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExamSessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExamSessionRequest;
use App\Http\Requests\Admin\UpdateExamSessionRequest;
use App\Models\ExamSession;
use App\Services\ExamSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamSessionController extends Controller
{
    public function __construct(
        private readonly ExamSessionService $examSessionService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $examSessions = ExamSession::query()
            ->with(['creator', 'updater'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query
                        ->where('display_title', 'like', "%{$search}%")
                        ->orWhere('academic_year', 'like', "%{$search}%")
                        ->orWhere('semester', 'like', "%{$search}%")
                        ->orWhere('exam_type', 'like', "%{$search}%")
                        ->orWhere('round_name', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('exam_date')
            ->orderByDesc('start_time')
            ->paginate(10)
            ->withQueryString();

        return view('admin.exam-sessions.index', [
            'examSessions' => $examSessions,
            'statuses' => ExamSessionStatus::cases(),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.exam-sessions.create');
    }

    public function store(StoreExamSessionRequest $request): RedirectResponse
    {
        $this->examSessionService->create(
            data: $request->validated(),
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.exam-sessions.index')
            ->with('success', 'สร้างรอบสอบเรียบร้อยแล้ว');
    }

    public function show(ExamSession $examSession): View
    {
        return view('admin.exam-sessions.show', [
            'examSession' => $examSession->load(['creator', 'updater']),
        ]);
    }

    public function edit(ExamSession $examSession): View
    {
        if ($examSession->status === ExamSessionStatus::ENDED && ! request()->user()->canForceDelete()) {
            abort(403, 'รอบสอบที่สิ้นสุดแล้วแก้ไขได้เฉพาะแอดมิน');
        }

        return view('admin.exam-sessions.edit', [
            'examSession' => $examSession,
        ]);
    }

    public function update(
        UpdateExamSessionRequest $request,
        ExamSession $examSession,
    ): RedirectResponse {
        $this->examSessionService->update(
            examSession: $examSession,
            data: $request->validated(),
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.exam-sessions.index')
            ->with('success', 'บันทึกข้อมูลรอบสอบเรียบร้อยแล้ว');
    }

    public function copy(Request $request, ExamSession $examSession): RedirectResponse
    {
        $copy = $this->examSessionService->duplicate(
            examSession: $examSession,
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.exam-sessions.edit', $copy)
            ->with('success', 'คัดลอกรอบสอบพร้อมข้อมูลเรียบร้อยแล้ว สามารถแก้ไขรายละเอียดสำเนานี้ต่อได้');
    }

    public function destroy(Request $request, ExamSession $examSession): RedirectResponse
    {
        if (! $request->user()?->canForceDelete()) {
            abort(403, 'ลบรอบสอบได้เฉพาะแอดมิน');
        }

        $this->examSessionService->delete(
            examSession: $examSession,
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.exam-sessions.index')
            ->with('success', 'ลบรอบสอบเรียบร้อยแล้ว');
    }

    public function start(Request $request, ExamSession $examSession): RedirectResponse
    {
        if (! $examSession->status->canStart()) {
            return back()->withErrors([
                'exam_session' => 'สถานะปัจจุบันไม่สามารถเริ่มสอบได้',
            ]);
        }

        $this->examSessionService->changeStatus(
            examSession: $examSession,
            status: ExamSessionStatus::ACTIVE,
            actor: $request->user(),
            request: $request,
        );

        return back()->with('success', 'เริ่มรอบสอบเรียบร้อยแล้ว');
    }

    public function pause(Request $request, ExamSession $examSession): RedirectResponse
    {
        if (! $examSession->status->canPause()) {
            return back()->withErrors([
                'exam_session' => 'สถานะปัจจุบันไม่สามารถหยุดชั่วคราวได้',
            ]);
        }

        $this->examSessionService->changeStatus(
            examSession: $examSession,
            status: ExamSessionStatus::PAUSED,
            actor: $request->user(),
            request: $request,
        );

        return back()->with('success', 'หยุดรอบสอบชั่วคราวแล้ว');
    }

    public function resume(Request $request, ExamSession $examSession): RedirectResponse
    {
        if (! $examSession->status->canResume()) {
            return back()->withErrors([
                'exam_session' => 'สถานะปัจจุบันไม่สามารถกลับมาดำเนินการได้',
            ]);
        }

        $this->examSessionService->changeStatus(
            examSession: $examSession,
            status: ExamSessionStatus::RESUMED,
            actor: $request->user(),
            request: $request,
        );

        return back()->with('success', 'กลับมาดำเนินรอบสอบแล้ว');
    }

    public function end(Request $request, ExamSession $examSession): RedirectResponse
    {
        if (! $examSession->status->canEnd()) {
            return back()->withErrors([
                'exam_session' => 'รอบสอบนี้สิ้นสุดแล้ว',
            ]);
        }

        $this->examSessionService->changeStatus(
            examSession: $examSession,
            status: ExamSessionStatus::ENDED,
            actor: $request->user(),
            request: $request,
        );

        return back()->with('success', 'สิ้นสุดรอบสอบเรียบร้อยแล้ว');
    }
}
