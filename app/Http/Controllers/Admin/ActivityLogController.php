<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'exam_session_id' => $request->string('exam_session_id')->toString(),
            'module' => $request->string('module')->toString(),
            'action' => $request->string('action')->toString(),
            'user_id' => $request->string('user_id')->toString(),
        ];

        $activityLogs = ActivityLog::query()
            ->with(['user', 'examSession'])
            ->when($filters['exam_session_id'], function ($query, string $examSessionId): void {
                $query->where('exam_session_id', $examSessionId);
            })
            ->when($filters['module'], function ($query, string $module): void {
                $query->where('module', $module);
            })
            ->when($filters['action'], function ($query, string $action): void {
                $query->where('action', $action);
            })
            ->when($filters['user_id'], function ($query, string $userId): void {
                $query->where('user_id', $userId);
            })
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $groupedActivityLogs = $activityLogs
            ->getCollection()
            ->groupBy(fn (ActivityLog $activityLog): string => $activityLog->exam_session_id
                ? 'exam_'.$activityLog->exam_session_id
                : 'uncategorized');

        return view('admin.activity-logs.index', [
            'activityLogs' => $activityLogs,
            'groupedActivityLogs' => $groupedActivityLogs,
            'examSessions' => ExamSession::query()
                ->orderByDesc('exam_date')
                ->orderByDesc('start_time')
                ->get(['id', 'display_title', 'status', 'exam_date', 'start_time']),
            'modules' => ActivityLog::query()
                ->select('module')
                ->distinct()
                ->orderBy('module')
                ->pluck('module'),
            'actions' => ActivityLog::query()
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action'),
            'users' => User::query()
                ->whereIn(
                    'id',
                    ActivityLog::query()
                        ->whereNotNull('user_id')
                        ->select('user_id')
                )
                ->orderBy('name')
                ->get(['id', 'name', 'username']),
            'filters' => $filters,
        ]);
    }
}
