<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProblemReportStatus;
use App\Enums\ProblemUrgency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProblemReportStatusRequest;
use App\Models\ProblemReport;
use App\Services\ProblemReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProblemReportController extends Controller
{
    public function __construct(
        private readonly ProblemReportService $problemReportService,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $urgency = (string) $request->query('urgency', '');

        $problemReports = ProblemReport::query()
            ->with(['examSession', 'viewerSession', 'assignee'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($urgency !== '', fn ($query) => $query->where('urgency', $urgency))
            ->latest('received_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.problem-reports.index', [
            'problemReports' => $problemReports,
            'statuses' => ProblemReportStatus::cases(),
            'urgencies' => ProblemUrgency::cases(),
            'filters' => [
                'status' => $status,
                'urgency' => $urgency,
            ],
        ]);
    }

    public function update(
        UpdateProblemReportStatusRequest $request,
        ProblemReport $problemReport,
    ): RedirectResponse {
        $this->problemReportService->updateStatus(
            problemReport: $problemReport,
            status: ProblemReportStatus::from($request->string('status')->toString()),
            resolutionNote: $request->string('resolution_note')->toString() ?: null,
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.problem-reports.index')
            ->with('success', 'อัปเดตสถานะปัญหาเรียบร้อยแล้ว');
    }
}
