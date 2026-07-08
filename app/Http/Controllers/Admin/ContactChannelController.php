<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExamSessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreContactChannelRequest;
use App\Http\Requests\Admin\UpdateContactChannelRequest;
use App\Models\ContactChannel;
use App\Models\ExamSession;
use App\Services\ContactChannelService;
use App\Services\DisplayStateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactChannelController extends Controller
{
    public function __construct(
        private readonly ContactChannelService $contactChannelService,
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
            $this->displayStateService->ensureInitialized($selectedExamSession, $request->user());
        }

        return view('admin.contact-channels.index', [
            'examSessions' => $examSessions,
            'selectedExamSession' => $selectedExamSession,
            'contactChannels' => $selectedExamSession?->contactChannels()
                ->orderBy('display_order')
                ->latest('created_at')
                ->paginate(15) ?? collect(),
            'types' => ['phone', 'line', 'email', 'url', 'other'],
        ]);
    }

    public function store(StoreContactChannelRequest $request): RedirectResponse
    {
        $examSession = ExamSession::query()->findOrFail($request->integer('exam_session_id'));

        $this->contactChannelService->create(
            examSession: $examSession,
            data: $request->validated(),
            qrImage: $request->file('qr_image'),
            request: $request,
        );

        return $this->redirectToChannels($examSession, 'สร้างช่องทางติดต่อเรียบร้อยแล้ว');
    }

    public function update(UpdateContactChannelRequest $request, ContactChannel $contactChannel): RedirectResponse
    {
        $this->contactChannelService->update(
            contactChannel: $contactChannel,
            data: $request->validated(),
            qrImage: $request->file('qr_image'),
            request: $request,
        );

        return $this->redirectToChannels($contactChannel->examSession, 'แก้ไขช่องทางติดต่อเรียบร้อยแล้ว');
    }

    public function toggle(Request $request, ContactChannel $contactChannel): RedirectResponse
    {
        $this->contactChannelService->toggle($contactChannel, $request);

        return $this->redirectToChannels($contactChannel->examSession, 'เปลี่ยนสถานะช่องทางติดต่อเรียบร้อยแล้ว');
    }

    private function redirectToChannels(ExamSession $examSession, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.contact-channels.index', ['exam_session_id' => $examSession->id])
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
