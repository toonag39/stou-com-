<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExamSessionStatus;
use App\Enums\LiveMessageLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeSceneRequest;
use App\Http\Requests\Admin\StoreLiveMessageRequest;
use App\Http\Requests\Admin\UpdateLiveMessageRequest;
use App\Models\ExamSession;
use App\Models\LiveMessage;
use App\Models\Scene;
use App\Services\DisplayStateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LiveControlController extends Controller
{
    public function __construct(
        private readonly DisplayStateService $displayStateService,
    ) {}

    public function index(Request $request): View
    {
        $examSessions = ExamSession::query()
            ->orderByRaw("
                CASE status
                    WHEN 'active' THEN 1
                    WHEN 'resumed' THEN 2
                    WHEN 'paused' THEN 3
                    WHEN 'not_started' THEN 4
                    WHEN 'draft' THEN 5
                    WHEN 'ended' THEN 6
                    ELSE 7
                END
            ")
            ->orderByDesc('exam_date')
            ->orderByDesc('start_time')
            ->get();

        $selectedExamSession = $this->resolveExamSession($request, $examSessions);
        $displayState = null;
        $scenes = collect();
        $activeLiveMessage = null;

        if ($selectedExamSession !== null) {
            $displayState = $this->displayStateService->ensureInitialized(
                $selectedExamSession,
                $request->user(),
            )->load(['currentScene', 'updater']);

            $scenes = $selectedExamSession
                ->scenes()
                ->where('is_active', true)
                ->orderBy('display_order')
                ->get();

            $activeLiveMessage = $selectedExamSession
                ->liveMessages()
                ->where('is_active', true)
                ->latest('created_at')
                ->first();
        }

        return view('admin.live-control.index', [
            'examSessions' => $examSessions,
            'selectedExamSession' => $selectedExamSession,
            'displayState' => $displayState,
            'scenes' => $scenes,
            'activeLiveMessage' => $activeLiveMessage,
            'levels' => LiveMessageLevel::cases(),
        ]);
    }

    public function changeScene(ChangeSceneRequest $request): RedirectResponse
    {
        $examSession = ExamSession::query()->findOrFail($request->integer('exam_session_id'));
        $scene = Scene::query()
            ->where('exam_session_id', $examSession->id)
            ->where('is_active', true)
            ->findOrFail($request->integer('scene_id'));

        $this->displayStateService->changeScene(
            examSession: $examSession,
            scene: $scene,
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.control-center', ['exam_session_id' => $examSession->id])
            ->with('success', 'เปลี่ยน Scene ปัจจุบันเรียบร้อยแล้ว');
    }

    public function publishMessage(StoreLiveMessageRequest $request): RedirectResponse
    {
        $examSession = ExamSession::query()->findOrFail($request->integer('exam_session_id'));

        $this->displayStateService->publishLiveMessage(
            examSession: $examSession,
            message: $request->string('message')->toString(),
            level: LiveMessageLevel::from($request->string('level')->toString()),
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.control-center', ['exam_session_id' => $examSession->id])
            ->with('success', 'ส่งข้อความแถบสื่อสารสดเรียบร้อยแล้ว');
    }

    public function disableMessage(Request $request, LiveMessage $liveMessage): RedirectResponse
    {
        $this->displayStateService->disableLiveMessage(
            liveMessage: $liveMessage,
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.control-center', ['exam_session_id' => $liveMessage->exam_session_id])
            ->with('success', 'ปิดข้อความแถบสื่อสารสดแล้ว');
    }

    public function updateMessage(
        UpdateLiveMessageRequest $request,
        LiveMessage $liveMessage,
    ): RedirectResponse {
        $this->displayStateService->updateLiveMessage(
            liveMessage: $liveMessage,
            message: $request->string('message')->toString(),
            level: LiveMessageLevel::from($request->string('level')->toString()),
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.control-center', ['exam_session_id' => $liveMessage->exam_session_id])
            ->with('success', 'แก้ไขข้อความแถบสื่อสารสดเรียบร้อยแล้ว');
    }

    private function resolveExamSession(Request $request, $examSessions): ?ExamSession
    {
        if ($request->filled('exam_session_id')) {
            return $examSessions->firstWhere('id', $request->integer('exam_session_id'));
        }

        return $examSessions->first(
            fn (ExamSession $examSession): bool => in_array($examSession->status, [
                ExamSessionStatus::ACTIVE,
                ExamSessionStatus::RESUMED,
                ExamSessionStatus::PAUSED,
                ExamSessionStatus::NOT_STARTED,
                ExamSessionStatus::DRAFT,
            ], true),
        ) ?? $examSessions->first();
    }
}
