<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExamSessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAutoPlaylistRequest;
use App\Models\AutoPlaylist;
use App\Models\ExamSession;
use App\Services\AutoPlaylistService;
use App\Services\DisplayStateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AutoPlaylistController extends Controller
{
    public function __construct(
        private readonly AutoPlaylistService $autoPlaylistService,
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
        $scenes = collect();

        if ($selectedExamSession !== null) {
            $this->displayStateService->ensureInitialized($selectedExamSession, $request->user());
            $scenes = $selectedExamSession->scenes()
                ->where('is_active', true)
                ->orderBy('display_order')
                ->get();
        }

        return view('admin.auto-playlists.index', [
            'examSessions' => $examSessions,
            'selectedExamSession' => $selectedExamSession,
            'scenes' => $scenes,
            'playlists' => $selectedExamSession?->autoPlaylists()
                ->with(['items.scene'])
                ->latest('created_at')
                ->paginate(10) ?? collect(),
        ]);
    }

    public function store(StoreAutoPlaylistRequest $request): RedirectResponse
    {
        $examSession = ExamSession::query()->findOrFail($request->integer('exam_session_id'));

        $this->autoPlaylistService->create(
            examSession: $examSession,
            data: $request->validated(),
            actor: $request->user(),
            request: $request,
        );

        return $this->redirectToPlaylists($examSession, 'สร้าง Auto Playlist เรียบร้อยแล้ว');
    }

    public function activate(Request $request, AutoPlaylist $autoPlaylist): RedirectResponse
    {
        $this->autoPlaylistService->activate($autoPlaylist, $request->user(), $request);

        return $this->redirectToPlaylists($autoPlaylist->examSession, 'เปิดใช้งาน Auto Playlist เรียบร้อยแล้ว');
    }

    public function deactivate(Request $request, AutoPlaylist $autoPlaylist): RedirectResponse
    {
        $this->autoPlaylistService->deactivate($autoPlaylist, $request->user(), $request);

        return $this->redirectToPlaylists($autoPlaylist->examSession, 'ปิด Auto Playlist เรียบร้อยแล้ว');
    }

    private function redirectToPlaylists(ExamSession $examSession, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.auto-playlists.index', ['exam_session_id' => $examSession->id])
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
