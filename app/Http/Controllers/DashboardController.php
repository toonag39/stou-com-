<?php

namespace App\Http\Controllers;

use App\Enums\ExamSessionStatus;
use App\Enums\ProblemReportStatus;
use App\Enums\ProblemUrgency;
use App\Enums\UserRole;
use App\Enums\ViewerSessionStatus;
use App\Models\AutoPlaylist;
use App\Models\ContactChannel;
use App\Models\ExamSession;
use App\Models\ImageAnnouncement;
use App\Models\ProblemReport;
use App\Models\TextAnnouncement;
use App\Models\ViewerSession;
use App\Models\VoiceBroadcast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        $view = match ($user->role) {
            UserRole::SYSTEM_ADMIN,
            UserRole::MANAGEMENT_ADMIN => 'admin.dashboard',

            UserRole::QUESTION_COMMITTEE => 'question.dashboard',

            UserRole::EXECUTIVE => 'executive.dashboard',
        };

        $data = [
            'user' => $user,
        ];

        if (in_array($user->role, [
            UserRole::SYSTEM_ADMIN,
            UserRole::MANAGEMENT_ADMIN,
            UserRole::EXECUTIVE,
        ], true)) {
            $data += $this->dashboardData();
        }

        return view($view, $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function dashboardData(): array
    {
        $currentExamSession = ExamSession::query()
            ->whereIn('status', [
                ExamSessionStatus::ACTIVE,
                ExamSessionStatus::RESUMED,
                ExamSessionStatus::PAUSED,
                ExamSessionStatus::NOT_STARTED,
            ])
            ->orderByDesc('start_time')
            ->first();

        $problemScope = ProblemReport::query();
        $viewerScope = ViewerSession::query();

        if ($currentExamSession) {
            $problemScope->where('exam_session_id', $currentExamSession->id);
            $viewerScope->where('exam_session_id', $currentExamSession->id);
        }

        $openProblemScope = (clone $problemScope)
            ->where('status', '!=', ProblemReportStatus::RESOLVED->value);

        return [
            'currentExamSession' => $currentExamSession,
            'totalExamSessionsCount' => ExamSession::query()->count(),
            'activeExamSessionsCount' => ExamSession::query()
                ->whereIn('status', [
                    ExamSessionStatus::ACTIVE,
                    ExamSessionStatus::RESUMED,
                    ExamSessionStatus::PAUSED,
                ])
                ->count(),
            'draftExamSessionsCount' => ExamSession::query()
                ->where('status', ExamSessionStatus::DRAFT->value)
                ->count(),
            'onlineViewersCount' => (clone $viewerScope)
                ->whereIn('status', [
                    ViewerSessionStatus::ONLINE->value,
                    ViewerSessionStatus::READY->value,
                ])
                ->count(),
            'openProblemsCount' => (clone $openProblemScope)->count(),
            'criticalOpenProblemsCount' => (clone $openProblemScope)
                ->where('urgency', ProblemUrgency::CRITICAL->value)
                ->count(),
            'problemStatusCounts' => [
                ProblemReportStatus::NEW->value => (clone $problemScope)
                    ->where('status', ProblemReportStatus::NEW->value)
                    ->count(),
                ProblemReportStatus::IN_PROGRESS->value => (clone $problemScope)
                    ->where('status', ProblemReportStatus::IN_PROGRESS->value)
                    ->count(),
                ProblemReportStatus::RESOLVED->value => (clone $problemScope)
                    ->where('status', ProblemReportStatus::RESOLVED->value)
                    ->count(),
            ],
            'recentProblemReports' => (clone $problemScope)
                ->with(['examSession', 'viewerSession'])
                ->latest('received_at')
                ->limit(5)
                ->get(),
            'recentExamSessions' => ExamSession::query()
                ->latest('updated_at')
                ->limit(5)
                ->get(),
            'activeTextAnnouncementsCount' => TextAnnouncement::query()
                ->when($currentExamSession, fn ($query) => $query->where('exam_session_id', $currentExamSession->id))
                ->where('is_active', true)
                ->count(),
            'activeImageAnnouncementsCount' => ImageAnnouncement::query()
                ->when($currentExamSession, fn ($query) => $query->where('exam_session_id', $currentExamSession->id))
                ->where('is_active', true)
                ->count(),
            'publishedVoiceBroadcastsCount' => VoiceBroadcast::query()
                ->when($currentExamSession, fn ($query) => $query->where('exam_session_id', $currentExamSession->id))
                ->where('status', 'published')
                ->count(),
            'activeAutoPlaylistsCount' => AutoPlaylist::query()
                ->when($currentExamSession, fn ($query) => $query->where('exam_session_id', $currentExamSession->id))
                ->where('is_active', true)
                ->count(),
            'activeContactChannelsCount' => ContactChannel::query()
                ->when($currentExamSession, fn ($query) => $query->where('exam_session_id', $currentExamSession->id))
                ->where('is_active', true)
                ->count(),
        ];
    }
}
