<?php

namespace App\Services;

use App\Enums\ProblemReportStatus;
use App\Models\ProblemReport;
use App\Models\User;
use App\Models\ViewerSession;
use Illuminate\Http\Request;

class ProblemReportService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function report(ViewerSession $viewerSession, array $data, Request $request): ProblemReport
    {
        $problemReport = ProblemReport::query()->create([
            'exam_session_id' => $viewerSession->exam_session_id,
            'viewer_session_id' => $viewerSession->id,
            'reporter_workstation' => $viewerSession->workstation_name,
            'problem_type' => $data['problem_type'],
            'urgency' => $data['urgency'],
            'description' => $data['description'],
            'status' => ProblemReportStatus::NEW,
            'received_at' => now(),
        ]);

        $this->auditLogService->record(
            action: 'problem.reported',
            module: 'problem_reporting',
            target: $problemReport,
            newValues: $this->auditPayload($problemReport),
            request: $request,
        );

        return $problemReport;
    }

    public function updateStatus(
        ProblemReport $problemReport,
        ProblemReportStatus $status,
        ?string $resolutionNote,
        User $actor,
        Request $request,
    ): ProblemReport {
        $oldValues = $this->auditPayload($problemReport);

        $problemReport->forceFill([
            'status' => $status,
            'assigned_to' => $actor->id,
            'resolution_note' => $resolutionNote,
            'resolved_at' => $status === ProblemReportStatus::RESOLVED
                ? now()
                : null,
        ])->save();

        $this->auditLogService->record(
            action: 'problem.status_changed',
            module: 'problem_reporting',
            target: $problemReport,
            oldValues: $oldValues,
            newValues: $this->auditPayload($problemReport->refresh()),
            request: $request,
        );

        return $problemReport;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(ProblemReport $problemReport): array
    {
        return [
            'id' => $problemReport->id,
            'exam_session_id' => $problemReport->exam_session_id,
            'viewer_session_id' => $problemReport->viewer_session_id,
            'reporter_workstation' => $problemReport->reporter_workstation,
            'problem_type' => $problemReport->problem_type,
            'urgency' => $problemReport->urgency?->value,
            'status' => $problemReport->status?->value,
            'assigned_to' => $problemReport->assigned_to,
            'resolved_at' => $problemReport->resolved_at?->toIso8601String(),
        ];
    }
}
