<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExamSessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreImageAnnouncementRequest;
use App\Http\Requests\Admin\StoreTextAnnouncementRequest;
use App\Http\Requests\Admin\UpdateImageAnnouncementRequest;
use App\Http\Requests\Admin\UpdateTextAnnouncementRequest;
use App\Models\ExamSession;
use App\Models\ImageAnnouncement;
use App\Models\TextAnnouncement;
use App\Services\AnnouncementService;
use App\Services\DisplayStateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(
        private readonly AnnouncementService $announcementService,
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

        if ($selectedExamSession !== null) {
            $this->displayStateService->ensureInitialized(
                examSession: $selectedExamSession,
                actor: $request->user(),
            );
        }

        $announcementSummary = null;

        if ($selectedExamSession !== null) {
            $textQuery = $selectedExamSession->textAnnouncements();
            $imageQuery = $selectedExamSession->imageAnnouncements();
            $announcementSummary = [
                'active_text' => (clone $textQuery)->where('is_active', true)->count(),
                'active_images' => (clone $imageQuery)->where('is_active', true)->count(),
                'exam_countdown' => (clone $textQuery)->where('show_on_exam_countdown', true)->count(),
                'submission_countdown' => (clone $textQuery)->where('show_on_submission_countdown', true)->count(),
            ];
        }

        return view('admin.announcements.index', [
            'examSessions' => $examSessions,
            'selectedExamSession' => $selectedExamSession,
            'announcementSummary' => $announcementSummary,
            'textAnnouncements' => $selectedExamSession?->textAnnouncements()
                ->with('creator')
                ->latest('is_pinned')
                ->orderBy('display_order')
                ->latest('created_at')
                ->paginate(10, ['*'], 'text_page') ?? collect(),
            'imageAnnouncements' => $selectedExamSession?->imageAnnouncements()
                ->with('creator')
                ->latest('is_pinned')
                ->orderBy('display_order')
                ->latest('created_at')
                ->paginate(10, ['*'], 'image_page') ?? collect(),
            'levels' => ['notice', 'warning', 'emergency'],
            'displayModes' => ['fit', 'fill', 'center'],
        ]);
    }

    public function storeText(StoreTextAnnouncementRequest $request): RedirectResponse
    {
        $examSession = ExamSession::query()->findOrFail($request->integer('exam_session_id'));

        $this->announcementService->createText(
            examSession: $examSession,
            data: $request->validated(),
            actor: $request->user(),
            request: $request,
        );

        return $this->redirectToAnnouncements($examSession, 'สร้างประกาศข้อความเรียบร้อยแล้ว');
    }

    public function updateText(
        UpdateTextAnnouncementRequest $request,
        TextAnnouncement $textAnnouncement,
    ): RedirectResponse {
        $this->announcementService->updateText(
            announcement: $textAnnouncement,
            data: $request->validated(),
            actor: $request->user(),
            request: $request,
        );

        return $this->redirectToAnnouncements($textAnnouncement->examSession, 'แก้ไขประกาศข้อความเรียบร้อยแล้ว');
    }

    public function copyText(Request $request, TextAnnouncement $textAnnouncement): RedirectResponse
    {
        $this->announcementService->copyText(
            announcement: $textAnnouncement,
            actor: $request->user(),
            request: $request,
        );

        return $this->redirectToAnnouncements($textAnnouncement->examSession, 'คัดลอกประกาศข้อความเรียบร้อยแล้ว');
    }

    public function toggleText(Request $request, TextAnnouncement $textAnnouncement): RedirectResponse
    {
        $this->announcementService->toggleText(
            announcement: $textAnnouncement,
            actor: $request->user(),
            request: $request,
        );

        return $this->redirectToAnnouncements($textAnnouncement->examSession, 'เปลี่ยนสถานะประกาศข้อความเรียบร้อยแล้ว');
    }

    public function storeImage(StoreImageAnnouncementRequest $request): RedirectResponse
    {
        $examSession = ExamSession::query()->findOrFail($request->integer('exam_session_id'));

        $this->announcementService->createImage(
            examSession: $examSession,
            data: $request->validated(),
            image: $request->file('image'),
            actor: $request->user(),
            request: $request,
        );

        return $this->redirectToAnnouncements($examSession, 'สร้างประกาศรูปภาพเรียบร้อยแล้ว');
    }

    public function updateImage(
        UpdateImageAnnouncementRequest $request,
        ImageAnnouncement $imageAnnouncement,
    ): RedirectResponse {
        $this->announcementService->updateImage(
            announcement: $imageAnnouncement,
            data: $request->validated(),
            image: $request->file('image'),
            actor: $request->user(),
            request: $request,
        );

        return $this->redirectToAnnouncements($imageAnnouncement->examSession, 'แก้ไขประกาศรูปภาพเรียบร้อยแล้ว');
    }

    public function copyImage(Request $request, ImageAnnouncement $imageAnnouncement): RedirectResponse
    {
        $this->announcementService->copyImage(
            announcement: $imageAnnouncement,
            actor: $request->user(),
            request: $request,
        );

        return $this->redirectToAnnouncements($imageAnnouncement->examSession, 'คัดลอกประกาศรูปภาพเรียบร้อยแล้ว');
    }

    public function toggleImage(Request $request, ImageAnnouncement $imageAnnouncement): RedirectResponse
    {
        $this->announcementService->toggleImage(
            announcement: $imageAnnouncement,
            actor: $request->user(),
            request: $request,
        );

        return $this->redirectToAnnouncements($imageAnnouncement->examSession, 'เปลี่ยนสถานะประกาศรูปภาพเรียบร้อยแล้ว');
    }

    private function redirectToAnnouncements(ExamSession $examSession, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.announcements.index', ['exam_session_id' => $examSession->id])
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
