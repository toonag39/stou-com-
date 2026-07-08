<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExamSessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVoiceBroadcastRequest;
use App\Models\ExamSession;
use App\Models\VoiceBroadcast;
use App\Services\VoiceBroadcastService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoiceBroadcastController extends Controller
{
    public function __construct(
        private readonly VoiceBroadcastService $voiceBroadcastService,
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

        return view('admin.voice-broadcasts.index', [
            'examSessions' => $examSessions,
            'selectedExamSession' => $selectedExamSession,
            'voiceBroadcasts' => $selectedExamSession?->voiceBroadcasts()
                ->withCount('playbackLogs')
                ->latest('created_at')
                ->paginate(15) ?? collect(),
            'levels' => ['notice', 'warning', 'emergency'],
        ]);
    }

    public function store(StoreVoiceBroadcastRequest $request): RedirectResponse
    {
        $examSession = ExamSession::query()->findOrFail($request->integer('exam_session_id'));

        $this->voiceBroadcastService->createDraft(
            examSession: $examSession,
            data: $request->validated(),
            audio: $request->file('audio'),
            actor: $request->user(),
            request: $request,
        );

        return $this->redirectToVoiceBroadcasts($examSession, 'สร้างเสียงประกาศแบบร่างเรียบร้อยแล้ว');
    }

    public function publish(Request $request, VoiceBroadcast $voiceBroadcast): RedirectResponse
    {
        $this->voiceBroadcastService->publish(
            voiceBroadcast: $voiceBroadcast,
            actor: $request->user(),
            request: $request,
        );

        return $this->redirectToVoiceBroadcasts($voiceBroadcast->examSession, 'เผยแพร่เสียงประกาศเรียบร้อยแล้ว');
    }

    public function cancel(Request $request, VoiceBroadcast $voiceBroadcast): RedirectResponse
    {
        $this->voiceBroadcastService->cancel(
            voiceBroadcast: $voiceBroadcast,
            actor: $request->user(),
            request: $request,
        );

        return $this->redirectToVoiceBroadcasts($voiceBroadcast->examSession, 'ยกเลิกเสียงประกาศเรียบร้อยแล้ว');
    }

    private function redirectToVoiceBroadcasts(ExamSession $examSession, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.voice-broadcasts.index', ['exam_session_id' => $examSession->id])
            ->with('success', $message);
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
